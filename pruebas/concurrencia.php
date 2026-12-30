<?php
require __DIR__.'/entorno.php';
if(PHP_SAPI!=='cli'||count($argv)!==4)exit(2);
try{$r=new RepositorioPDO(conectar(BASE_PRUEBAS));[$k,$h]=peticion($r);file_put_contents($argv[2],'listo');$limite=microtime(true)+15;while(!is_file($argv[3])){if(microtime(true)>$limite)throw new RuntimeException('Sin señal de inicio');usleep(10000);}try{$a=(new ServicioJornada($r))->confirmar((int)$argv[1],1,1,$k,$h);echo json_encode(['codigo'=>303,'id'=>$a['id']]);}catch(ErrorCaso $e){echo json_encode(['codigo'=>$e->getCode()]);}}catch(Throwable $e){fwrite(STDERR,$e->getMessage());exit(1);}
