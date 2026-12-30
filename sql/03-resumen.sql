USE aforo_caso09;
DROP PROCEDURE IF EXISTS resumen_local;
DELIMITER $$
CREATE PROCEDURE resumen_local(IN p_cuenta INT, IN p_sede INT, IN p_desde DATE, IN p_hasta DATE)
READS SQL DATA
BEGIN
 SELECT s.nombre AS sede, j.id AS jornada, c.fecha, c.nombre, c.limite, c.pico, c.primera_hora, c.saldo_final, c.rama
 FROM confirmacion c JOIN jornada j ON j.id=c.jornada_id JOIN sede s ON s.id=j.sede_id
 WHERE j.sede_id=p_sede AND c.fecha BETWEEN p_desde AND p_hasta
 AND EXISTS (SELECT 1 FROM cuenta a WHERE a.id=p_cuenta AND a.sede_id=j.sede_id AND a.rol='auditoria')
 ORDER BY c.fecha,j.id;
END$$
DELIMITER ;
