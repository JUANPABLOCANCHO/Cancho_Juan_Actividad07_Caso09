USE aforo_caso09;
SELECT j.id,j.version,j.estado,c.id AS comprobante,c.pico,c.primera_hora,c.saldo_final,c.rama FROM jornada j LEFT JOIN confirmacion c ON c.jornada_id=j.id WHERE j.id=1;
SELECT d.orden,d.codigo,d.hora,d.tipo,d.cantidad,d.ocupacion FROM detalle_jornada d JOIN confirmacion c ON c.id=d.confirmacion_id WHERE c.jornada_id=1 ORDER BY d.orden;
SELECT version,accion,cuenta_id,fecha,motivo FROM movimiento WHERE jornada_id=1 ORDER BY id;
CALL resumen_local(3,1,'2026-12-29','2026-12-29');
