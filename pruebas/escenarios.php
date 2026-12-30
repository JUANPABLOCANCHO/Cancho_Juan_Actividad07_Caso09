<?php
require_once __DIR__.'/entorno.php';
function dosProcesos(RepositorioPDO $r): array {
    $php=PHP_SAPI==='cli'?PHP_BINARY:configuracion()['php_cli'];
    if(!function_exists('proc_open')||!is_file($php))throw new RuntimeException('P08 requiere PHP CLI y proc_open. Ejecute integracion.php desde CMD.');
    $dir=sys_get_temp_dir().DIRECTORY_SEPARATOR.'aforo_'.bin2hex(random_bytes(6));mkdir($dir);$ps=[];$codigos=[];
    $go=$dir.'/inicio';$r->conexion->beginTransaction();$r->bloquear(1);
    try{foreach([2,7] as $a){$ready=$dir.'/'.$a.'.ready';$out=$dir.'/'.$a.'.out';$err=$dir.'/'.$a.'.err';$p=proc_open([$php,__DIR__.'/concurrencia.php',(string)$a,$ready,$go],[0=>['pipe','r'],1=>['file',$out,'w'],2=>['file',$err,'w']],$pipes,__DIR__);if(!is_resource($p))throw new RuntimeException('No se pudo iniciar proceso');fclose($pipes[0]);$ps[]=['p'=>$p,'ready'=>$ready,'out'=>$out,'err'=>$err];}
        $fin=microtime(true)+10;do{$listos=is_file($ps[0]['ready'])&&is_file($ps[1]['ready']);if(!$listos)usleep(20000);}while(!$listos&&microtime(true)<$fin);
        if(!$listos)throw new RuntimeException('Los procesos no llegaron a la barrera.');touch($go);usleep(300000);$r->conexion->commit();
        foreach($ps as &$p){$code=proc_close($p['p']);$p['p']=null;if($code!==0)throw new RuntimeException('Proceso: '.file_get_contents($p['err']));$codigos[]=json_decode(file_get_contents($p['out']),true,512,JSON_THROW_ON_ERROR)['codigo'];}unset($p);
    }finally{if($r->conexion->inTransaction())$r->conexion->rollBack();foreach($ps as $p)if(is_resource($p['p'])){proc_terminate($p['p']);proc_close($p['p']);}foreach(glob($dir.'/*')?:[] as $f)unlink($f);rmdir($dir);}sort($codigos);return $codigos;
}
function ejecutarCaso(string $caso): array {
    $lineas=[];$resumen='';$ok=false;$mensaje='';$r=null;$guard=null;$archivo=sys_get_temp_dir().DIRECTORY_SEPARATOR.'aforo_caso09_laboratorio.lock';
    try{
        $guard=fopen($archivo,'c');if(!$guard||!flock($guard,LOCK_EX|LOCK_NB))throw new RuntimeException('Hay otra prueba ejecutándose.');
        $r=reiniciar();$s=new ServicioJornada($r);
        if($caso==='P02')$r->guardar("UPDATE evento SET cantidad=8 WHERE jornada_id=1 AND version=1 AND codigo='E02'");
        if($caso==='P03')$r->guardar("UPDATE evento SET cantidad=16 WHERE jornada_id=1 AND version=1 AND codigo='S01'");
        if($caso==='P04')$r->guardar("UPDATE evento SET cantidad=5 WHERE jornada_id=1 AND version=1 AND codigo='E02'");
        if($caso==='VAR')$r->guardar("INSERT INTO evento(jornada_id,version,codigo,hora,tipo,cantidad) VALUES(1,1,'E03','09:40:00','Entrada',8)");
        [$k,$h]=peticion($r);$confirmar=fn()=>$s->confirmar(2,1,1,$k,$h);
        if(in_array($caso,['P01','P02','P04','VAR'],true)){
            $a=$confirmar();$esperado=['P01'=>[20,'09:10:00',12],'P02'=>[18,'09:10:00',10],'P04'=>[15,'09:00:00',7],'VAR'=>[20,'09:10:00',20]][$caso];
            comprobar([$a['pico'],$a['primera_hora'],$a['saldo_final']]===$esperado,'Pico '.$a['pico'].' | primera hora '.$a['primera_hora'].' | saldo '.$a['saldo_final'],$lineas);
            $d=$r->filas('SELECT ocupacion FROM detalle_jornada ORDER BY orden');$saldos=array_map('intval',array_column($d,'ocupacion'));
            comprobar($saldos===['P01'=>[15,10,20,12],'P02'=>[15,10,18,10],'P04'=>[15,10,15,7],'VAR'=>[15,10,20,12,20]][$caso],'Ocupaciones: '.implode(', ',$saldos),$lineas);
            $j=$r->jornada(1);comprobar((int)$j['version']===2&&$j['estado']==='Confirmado','Version 2 y Confirmado',$lineas);
            $fil=resumenCentro($r);$csv=(new ReporteCSV($r))->renderizar($fil);comprobar(count($fil)===1&&(int)$fil[0]['pico']===$a['pico']&&str_contains($csv,'TOTAL,1,,,,'.$a['pico'].',,'.$a['saldo_final'].','),'Resumen y CSV coinciden',$lineas);
        }elseif($caso==='P03'){$antes=fotoBD($r);esperarCodigo($confirmar,409);comprobar($antes===fotoBD($r),'HTTP 409, saldo negativo, sin cambios',$lineas);
        }elseif($caso==='P05'){$confirmar();$antes=fotoBD($r);esperarCodigo(fn()=>$s->validarAlcance($r->cuenta(5),$r->jornada(1)),403);esperarCodigo(fn()=>$s->confirmar(5,1,1,$k,$h),403);comprobar($antes===fotoBD($r),'Permiso de detalle y confirmacion: 403, sin cambios',$lineas);$rep=new ReporteCSV($r);esperarCodigo(fn()=>$rep->filtrar(6,1,'2026-12-29','2026-12-29'),403);$csv=$rep->renderizar($rep->filtrar(6,2,'2026-12-29','2026-12-29'));comprobar(!str_contains($csv,'Centro')&&$r->resumen(6,1,'2026-12-29','2026-12-29')===[],'Auditoria Sur no obtiene datos de Centro',$lineas);
        }elseif($caso==='P06'){$antes=fotoBD($r);$r->conexion->exec("CREATE TRIGGER fallo_prueba BEFORE INSERT ON detalle_jornada FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Fallo intencional P06'");$fallo=false;try{$confirmar();}catch(PDOException $e){$fallo=($e->errorInfo[0]??'')==='45000';}finally{$r->conexion->exec('DROP TRIGGER fallo_prueba');}comprobar($fallo&&$antes===fotoBD($r),'Fallo tras primera escritura, rollback completo',$lineas);$a=$confirmar();comprobar($a['pico']===20,'Reintento con la misma clave correcto',$lineas);
        }elseif($caso==='P07'){$a=$confirmar();$antes=fotoBD($r);$b=$confirmar();comprobar($b['reintento']&&$a['id']===$b['id']&&$antes===fotoBD($r),'Misma clave y contenido: comprobante original',$lineas);esperarCodigo(fn()=>$s->confirmar(2,1,1,$k,str_repeat('a',64)),409);esperarCodigo(fn()=>$s->confirmar(2,1,1,bin2hex(random_bytes(16)),$h),409);comprobar($antes===fotoBD($r),'Contenido distinto o version antigua: 409 sin cambios',$lineas);
        }elseif($caso==='P08'){$codigos=dosProcesos($r);$j=$r->jornada(1);comprobar($codigos===[303,409]&&(int)$j['version']===2&&(int)$r->fila('SELECT COUNT(*) AS n FROM confirmacion WHERE jornada_id=1')['n']===1,'Dos procesos: 303 y 409, una confirmacion, version 2',$lineas);$fil=resumenCentro($r);$ref=[['sede'=>'Centro','jornada'=>1,'fecha'=>'2026-12-29','nombre'=>'Feria del libro - Centro','limite'=>20,'pico'=>20,'primera_hora'=>'09:10:00','saldo_final'=>12,'rama'=>'Aforo completo']];comprobar((new ReporteCSV($r))->renderizar($fil)===(new ReporteCSV($r))->renderizar($ref),'Resumen y CSV iguales a P01',$lineas);
        }elseif($caso==='RF'){$s->devolver(2,1,1,'Revisar cantidad');[$cab,$f]=$r->version(1,2);foreach($f as &$x)if($x['codigo']==='E02')$x['cantidad']=8;unset($x);$s->enviar(1,1,2,$cab,$f);comprobar((int)$r->jornada(1)['version']===3&&count($r->filas('SELECT * FROM jornada_version WHERE jornada_id=1'))===3,'RF04 tres versiones conservadas',$lineas);$id=$s->enviar(1,0,0,$cab,$f);comprobar($r->jornada($id)['estado']==='En revision','RF02 solicitud nueva',$lineas);$r->guardar("UPDATE cuenta SET rol='supervisor' WHERE id=1");[$k2,$h2]=peticion($r,1,3);$antes=fotoBD($r);esperarCodigo(fn()=>$s->confirmar(1,1,3,$k2,$h2),403);comprobar($antes===fotoBD($r),'Autor con rol supervisor no puede confirmar',$lineas);}
        else throw new RuntimeException('Caso no reconocido');
        $ok=true;$mensaje='Comprobaciones correctas. Base de pruebas conservada.';
        $resumen=(new ReporteHTML($r))->renderizar(resumenCentro($r));
    }catch(Throwable $e){$mensaje=$e->getMessage();$lineas[]='FALLO '.$mensaje;$ok=false;}finally{if(is_resource($guard)){flock($guard,LOCK_UN);fclose($guard);}}
    return ['caso'=>$caso,'ok'=>$ok,'mensaje'=>$mensaje,'lineas'=>$lineas,'resumen'=>$resumen];
}
