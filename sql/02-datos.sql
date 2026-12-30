USE aforo_caso09;
START TRANSACTION;
INSERT INTO sede VALUES (1,'Centro'),(2,'Sur');
INSERT INTO cuenta VALUES (1,'operador_centro','$2y$12$bOsc5yNIZGKb3IzMjs2G1u7yz18FpnzebJgMfS2BnqTYGF2ILTNjO',1,'operador'),(2,'supervisor_centro','$2y$12$bOsc5yNIZGKb3IzMjs2G1u7yz18FpnzebJgMfS2BnqTYGF2ILTNjO',1,'supervisor'),(3,'auditoria_centro','$2y$12$bOsc5yNIZGKb3IzMjs2G1u7yz18FpnzebJgMfS2BnqTYGF2ILTNjO',1,'auditoria'),(4,'operador_sur','$2y$12$bOsc5yNIZGKb3IzMjs2G1u7yz18FpnzebJgMfS2BnqTYGF2ILTNjO',2,'operador'),(5,'supervisor_sur','$2y$12$bOsc5yNIZGKb3IzMjs2G1u7yz18FpnzebJgMfS2BnqTYGF2ILTNjO',2,'supervisor'),(6,'auditoria_sur','$2y$12$bOsc5yNIZGKb3IzMjs2G1u7yz18FpnzebJgMfS2BnqTYGF2ILTNjO',2,'auditoria'),(7,'supervisor_centro2','$2y$12$bOsc5yNIZGKb3IzMjs2G1u7yz18FpnzebJgMfS2BnqTYGF2ILTNjO',1,'supervisor');
INSERT INTO jornada VALUES (1,1,1,1,'En revision'),(2,2,4,1,'En revision');
INSERT INTO jornada_version VALUES (1,1,'2026-12-29','Feria del libro - Centro',20,'En revision',1,'2026-12-29 09:35:00'),(2,1,'2026-12-29','Feria del libro - Sur',20,'En revision',4,'2026-12-29 09:35:00');
INSERT INTO evento(jornada_id,version,codigo,hora,tipo,cantidad) VALUES (1,1,'E01','09:00:00','Entrada',15),(1,1,'E02','09:10:00','Entrada',10),(1,1,'S01','09:10:00','Salida',5),(1,1,'S02','09:30:00','Salida',8),(2,1,'E01','09:00:00','Entrada',8);
INSERT INTO movimiento(jornada_id,version,accion,cuenta_id,fecha) VALUES (1,1,'Envio',1,'2026-12-29 09:35:00'),(2,1,'Envio',4,'2026-12-29 09:35:00');
COMMIT;
