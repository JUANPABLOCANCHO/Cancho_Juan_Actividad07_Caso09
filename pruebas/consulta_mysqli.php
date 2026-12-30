<?php
if(PHP_SAPI!=='cli')exit;
require __DIR__.'/../src/bootstrap.php';
mysqli_report(MYSQLI_REPORT_ERROR|MYSQLI_REPORT_STRICT);
$c=configuracion();$base=($argv[3]??'')==='pruebas'?'aforo_caso09_pruebas':$c['database'];$id=(int)($argv[1]??1);$actor=(int)($argv[2]??3);
$db=new mysqli($c['host'],$c['user'],$c['password'],$base,$c['port']);$db->set_charset('utf8mb4');
$s=$db->prepare("SELECT j.id AS jornada,j.version,j.estado,c.pico,c.primera_hora,c.saldo_final,d.orden,d.codigo,d.hora,d.tipo,d.cantidad,d.ocupacion FROM jornada j JOIN confirmacion c ON c.jornada_id=j.id JOIN detalle_jornada d ON d.confirmacion_id=c.id JOIN cuenta a ON a.id=? AND a.sede_id=j.sede_id AND a.rol='auditoria' WHERE j.id=? ORDER BY d.orden");$s->bind_param('ii',$actor,$id);$s->execute();echo json_encode($s->get_result()->fetch_all(MYSQLI_ASSOC),JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR).PHP_EOL;
