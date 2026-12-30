<?php
if(PHP_SAPI!=='cli')exit;
require __DIR__.'/../src/Reglas.php';
$f=[['codigo'=>'E01','hora'=>'09:00','tipo'=>'Entrada','cantidad'=>15],['codigo'=>'E02','hora'=>'09:10','tipo'=>'Entrada','cantidad'=>10],['codigo'=>'S01','hora'=>'09:10','tipo'=>'Salida','cantidad'=>5],['codigo'=>'S02','hora'=>'09:30','tipo'=>'Salida','cantidad'=>8]];
function ok($c,$m){if(!$c)throw new RuntimeException($m);echo 'OK '.$m.PHP_EOL;}
function rechazo($f,$m){try{$f();}catch(ErrorCaso $e){ok($e->getCode()===409,$m);return;}throw new RuntimeException($m);}
$a=Reglas::calcular(20,$f);ok($a['pico']===20&&$a['primera_hora']==='09:10:00'&&$a['saldo_final']===12,'P01');ok(array_column($a['detalle'],'ocupacion')===[15,10,20,12],'Salidas antes de entradas');ok($a['rama']==='Aforo completo','Rama completa');
$g=$f;$g[1]['cantidad']=8;$a=Reglas::calcular(20,$g);ok($a['pico']===18&&$a['saldo_final']===10&&$a['rama']==='Con margen','P02');
$g=$f;$g[2]['cantidad']=16;rechazo(fn()=>Reglas::calcular(20,$g),'P03 negativo');
$g=$f;$g[1]['cantidad']=5;$a=Reglas::calcular(20,$g);ok($a['pico']===15&&$a['primera_hora']==='09:00:00'&&$a['saldo_final']===7,'P04 primer pico');
$g=$f;$g[]=['codigo'=>'E03','hora'=>'09:40','tipo'=>'Entrada','cantidad'=>8];$a=Reglas::calcular(20,$g);ok($a['pico']===20&&$a['primera_hora']==='09:10:00'&&$a['saldo_final']===20,'Variacion');
rechazo(fn()=>Reglas::calcular(19,$f),'Limite superado');rechazo(fn()=>Reglas::calcular(0,$f),'Limite cero');rechazo(fn()=>Reglas::calcular(20,[$f[2]]),'Sin entradas');$g=$f;$g[0]['cantidad']=1.5;rechazo(fn()=>Reglas::calcular(20,$g),'Cantidad fraccionaria');$g=$f;$g[1]['codigo']='E01';rechazo(fn()=>Reglas::calcular(20,$g),'Codigo repetido');$g=$f;$g[0]['hora']='25:00';rechazo(fn()=>Reglas::calcular(20,$g),'Hora invalida');$g=[['codigo'=>'B','hora'=>'09:00','tipo'=>'Entrada','cantidad'=>2],['codigo'=>'A','hora'=>'09:00','tipo'=>'Entrada','cantidad'=>2]];ok(array_column(Reglas::calcular(20,$g)['detalle'],'codigo')===['A','B'],'Desempate por codigo');echo 'Reglas terminadas'.PHP_EOL;
