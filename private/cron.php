<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require_once __DIR__.'/bootstrap.php';
try{$cfg=loadConfig();$db=connectState($cfg);$deadline=time()+45;$n=0;while($n<10&&time()<$deadline&&runOneJob($db,$cfg))$n++;echo "Drift Academy mail worker: $n jobs processed\n";}catch(Throwable $e){fwrite(STDERR,"Drift Academy mail worker failed\n");exit(1);}
