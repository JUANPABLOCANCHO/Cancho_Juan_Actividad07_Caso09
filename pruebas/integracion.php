<?php
if(PHP_SAPI!=='cli')exit;
require __DIR__.'/escenarios.php';
if(($argv[1]??'')!=='--reiniciar'){echo 'Use --reiniciar para reconstruir solo '.BASE_PRUEBAS.PHP_EOL;exit(1);}
$ok=true;foreach(['P01','P02','P03','P04','P05','P06','P07','P08','RF','VAR'] as $caso){$r=ejecutarCaso($caso);foreach($r['lineas'] as $l)echo $caso.' '.$l.PHP_EOL;$ok=$ok&&$r['ok'];}echo $ok?'Integracion terminada. Base de pruebas conservada con la variacion.'.PHP_EOL:'Hay pruebas pendientes de correccion.'.PHP_EOL;exit($ok?0:1);
