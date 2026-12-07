<?php
declare(strict_types=1);
require_once __DIR__.'/api.php';
function loadConfig():array{if(!is_file(__DIR__.'/config.php'))fail('Server ešte nie je nakonfigurovaný.',503);$cfg=require __DIR__.'/config.php';if(!is_array($cfg)||!is_string($cfg['session_secret']??null)||strlen($cfg['session_secret'])<48||!preg_match('/^[a-f0-9]{64}$/D',$cfg['encryption_key']??'')||empty($cfg['admin_password_hash'])||empty($cfg['db_password']))fail('Server ešte nie je nakonfigurovaný.',503);return $cfg;}
function connectState(array $cfg):DAState{try{$pdo=new PDO('mysql:host='.$cfg['db_host'].';port='.(int)$cfg['db_port'].';dbname='.$cfg['db_name'].';charset=utf8mb4',$cfg['db_user'],$cfg['db_password'],[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_EMULATE_PREPARES=>false,PDO::ATTR_TIMEOUT=>5]);return new DAState(new DARecordStore($pdo,$cfg['encryption_key']));}catch(Throwable){error_log('Drift Academy database connection unavailable');fail('Databáza nie je dostupná.',503);}}
