# Secuencia: cerrar jornada

```mermaid
sequenceDiagram
 participant N as Navegador
 participant C as Controlador
 participant S as ServicioJornada
 participant R as RepositorioPDO
 participant D as MySQL
 N->>C: POST id, versión, clave, huella
 C->>S: confirmar(cuenta, solicitud)
 S->>R: Leer cuenta y jornada
 R->>D: Consultar sede, rol, autor
 break Sin permiso
 S-->>C: 403
 C-->>N: Sin cambios
 end
 S->>D: BEGIN
 S->>R: bloquear(id), cuenta y eventos FOR UPDATE
 R->>D: Leer versión y clave vigente
 break Clave y contenido idénticos
 S->>D: COMMIT sin escrituras
 S-->>C: Comprobante original
 C-->>N: 303
 end
 break Clave distinta en contenido o versión antigua o regla inválida
 S->>D: ROLLBACK
 S-->>C: 409
 C-->>N: Sin cambios
 end
 alt Pico menor al límite
 S->>S: Con margen
 else Pico igual al límite
 S->>S: Aforo completo
 end
 S->>R: Guardar confirmación y detalle
 R->>D: INSERT y nueva versión e historial
 alt Falla de escritura
 S->>D: ROLLBACK
 S-->>C: 500
 C-->>N: Sin cambios
 else Correcto
 S->>D: COMMIT
 S-->>C: Comprobante
 C-->>N: 303 consultar resultado
 end
```
