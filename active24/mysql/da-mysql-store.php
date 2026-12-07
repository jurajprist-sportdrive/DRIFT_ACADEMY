<?php
declare(strict_types=1);
// Server-only storage class, compatible with the record protocol in V2.1.
final class DARecordStore {
    private PDO $db;
    private string $key;
    public function __construct(PDO $db, string $hexKey) {
        if (!preg_match('/\A[0-9a-f]{64}\z/i', $hexKey)) throw new InvalidArgumentException('Encryption key not configured');
        $this->db = $db; $this->key = hex2bin($hexKey);
    }
    public static function validKey(string $key): bool { return preg_match('/\A[A-Za-z0-9_-][A-Za-z0-9_.-]{0,199}\z/D',$key)===1; }
    private static function checkKey(string $key): void { if (!self::validKey($key)) throw new InvalidArgumentException('Invalid record key'); }
    public static function seal(string $key, string $etag, mixed $data, string $enc): string {
        $nonce=random_bytes(12); $tag='';
        $json=json_encode($data, JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE|JSON_PRESERVE_ZERO_FRACTION);
        $cipher=openssl_encrypt($json,'aes-256-gcm',$enc,OPENSSL_RAW_DATA,$nonce,$tag,$key."\0".$etag,16);
        if ($cipher===false) throw new RuntimeException('Encryption failed');
        return $nonce.$tag.$cipher;
    }
    public static function unseal(string $key,string $etag,string $payload,string $enc): mixed {
        if (strlen($payload)<29) throw new RuntimeException('Invalid record');
        $json=openssl_decrypt(substr($payload,28),'aes-256-gcm',$enc,OPENSSL_RAW_DATA,substr($payload,0,12),substr($payload,12,16),$key."\0".$etag);
        if ($json===false) throw new RuntimeException('Record authentication failed');
        return json_decode($json,false,512,JSON_THROW_ON_ERROR);
    }
    public function get(string $key): ?array {
        self::checkKey($key); $q=$this->db->prepare('SELECT etag,payload FROM da_records WHERE record_key=?'); $q->execute([$key]); $r=$q->fetch(PDO::FETCH_ASSOC);
        return $r===false?null:['etag'=>$r['etag'],'data'=>self::unseal($key,$r['etag'],$r['payload'],$this->key)];
    }
    public function set(string $key,mixed $data,bool $onlyIfNew=false,?string $onlyIfMatch=null): array {
        self::checkKey($key);
        if ($onlyIfNew && $onlyIfMatch!==null) throw new InvalidArgumentException('Conflicting write conditions');
        if ($onlyIfMatch!==null&&!preg_match('/\A[0-9a-f]{32}\z/D',$onlyIfMatch)) throw new InvalidArgumentException('Invalid version');
        $etag=bin2hex(random_bytes(16)); $payload=self::seal($key,$etag,$data,$this->key);
        if ($onlyIfNew) {
            $q=$this->db->prepare('INSERT INTO da_records(record_key,etag,payload) VALUES(?,?,?)');
            try {$q->execute([$key,$etag,$payload]);} catch(PDOException $e) {if (($e->errorInfo[1]??null)==1062) return ['modified'=>false]; throw $e;}
        } elseif ($onlyIfMatch!==null) {
            $q=$this->db->prepare('UPDATE da_records SET etag=?,payload=? WHERE record_key=? AND etag=?'); $q->execute([$etag,$payload,$key,$onlyIfMatch]);
            if ($q->rowCount()!==1) return ['modified'=>false];
        } else {
            $q=$this->db->prepare('INSERT INTO da_records(record_key,etag,payload) VALUES(?,?,?) AS incoming ON DUPLICATE KEY UPDATE etag=incoming.etag,payload=incoming.payload'); $q->execute([$key,$etag,$payload]);
        }
        return ['modified'=>true,'etag'=>$etag];
    }
    public function delete(string $key): array { self::checkKey($key); $q=$this->db->prepare('DELETE FROM da_records WHERE record_key=?');$q->execute([$key]); return ['deleted'=>true]; }
    public function list(string $prefix='',string $cursor=''): array {
        if ($prefix!=='') self::checkKey($prefix); if($cursor!=='') self::checkKey($cursor);
        $q=$this->db->prepare('SELECT record_key FROM da_records WHERE record_key > ? AND LEFT(record_key,?)=CAST(? AS BINARY) ORDER BY record_key LIMIT 201');
        $q->execute([$cursor,strlen($prefix),$prefix]); $keys=$q->fetchAll(PDO::FETCH_COLUMN);$more=count($keys)>200;$keys=array_slice($keys,0,200);
        return ['blobs'=>array_map(fn($k)=>['key'=>$k],$keys),'cursor'=>$more?end($keys):null];
    }
}
