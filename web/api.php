<?php
declare(strict_types=1);
ini_set('display_errors','0');
header('Cache-Control: no-store, private');header('Referrer-Policy: no-referrer');header('X-Content-Type-Options: nosniff');header('X-Robots-Tag: noindex, nofollow');
require_once dirname(__DIR__).'/private/bootstrap.php';
try{
 $route=$_GET['route']??'';if(!is_string($route)||!preg_match('/^(admin|booking|calendar|config|email-templates|orders|request|reservations)$/D',$route))fail('Neznáme API.',404);
 $method=$_SERVER['REQUEST_METHOD']??'GET';if(!in_array($method,['GET','POST','PUT','PATCH','DELETE'],true))fail('Nepodporovaná metóda.',405);
 if((empty($_SERVER['HTTPS'])||$_SERVER['HTTPS']==='off')&&($_SERVER['SERVER_PORT']??'')!='443')fail('Použi zabezpečené HTTPS.',403);
 $cfg=loadConfig();$action=$_GET['action']??'';if(!is_string($action))fail('Neplatná akcia.');
 $d=[];if($method!=='GET'){$origin=$_SERVER['HTTP_ORIGIN']??'';if($origin&&!in_array($origin,['https://drift-academy.sk','https://www.drift-academy.sk'],true))fail('Prístup zamietnutý.',403);if(($_SERVER['HTTP_SEC_FETCH_SITE']??'')==='cross-site')fail('Prístup zamietnutý.',403);if($route==='admin'&&$action==='logout'&&$method==='POST'){$raw='{}';}else{if(!str_starts_with(strtolower($_SERVER['CONTENT_TYPE']??''),'application/json'))fail('Nepodporovaný formát.',415);$limit=$route==='orders'&&$action==='invoice'&&authenticated($cfg)?3145728:1048576;$raw=file_get_contents('php://input',false,null,0,$limit+1);}if(strlen($raw)>($limit??1048576))fail('Príliš veľká požiadavka.',413);try{$d=json_decode($raw,true,512,JSON_THROW_ON_ERROR);}catch(JsonException){fail('Neplatný formulár.');}if(!is_array($d))fail('Neplatné údaje.');}
 $db=connectState($cfg);$out=dispatch($db,$cfg,$route,$method,$action,$d,authenticated($cfg));if(isset($out['__pdf'])){header('Content-Type: application/pdf');$filename=preg_replace('/[^A-Za-z0-9._-]/','_',$out['__filename']??'Drift-Academy-zmluva.pdf');header('Content-Disposition: '.(!empty($out['__download'])?'attachment':'inline').'; filename="'.$filename.'"');echo $out['__pdf'];}else{header('Content-Type: application/json; charset=utf-8');echo json_encode($out,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE);}
}catch(DAError $e){http_response_code($e->status);header('Content-Type: application/json; charset=utf-8');echo json_encode(['error'=>$e->getMessage()],JSON_UNESCAPED_UNICODE);}catch(Throwable $e){error_log('Drift Academy API error: '.get_class($e));http_response_code(500);header('Content-Type: application/json; charset=utf-8');echo '{"error":"Serverová chyba."}';}
