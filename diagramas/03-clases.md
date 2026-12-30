# Clases y entidades

```mermaid
classDiagram
 class Controlador {
 +ejecutar()
 }
 class ServicioJornada {
 +validarAlcance(a,j)
 +enviar(actor,id,v,cab,filas)
 +devolver(actor,id,v,motivo)
 +confirmar(actor,id,v,clave,huella)
 }
 class Reglas {
 +calcular(limite,filas)
 +huella(version,cab,filas)
 }
 class Repositorio {
 <<interface>>
 +bloquear(id)
 +buscarClave(clave)
 +guardar(sql,p)
 }
 class RepositorioPDO {
 +PDO conexion
 +version(id,v,bloqueo)
 +resumen(actor,sede,desde,hasta)
 }
 class Reporte {
 <<abstract>>
 +filtrar(actor,sede,desde,hasta)
 +renderizar(filas)
 }
 class ReporteHTML
 class ReporteCSV
 class Cuenta {
 id
 rol
 sede_id
 }
 class Jornada {
 id
 autor_id
 sede_id
 version
 estado
 }
 class JornadaVersion {
 version
 fecha
 nombre
 limite
 }
 class Evento {
 id
 codigo
 hora
 tipo
 cantidad
 }
 class Confirmacion {
 clave
 huella
 cuenta_id
 pico
 primera_hora
 saldo_final
 }
 class DetalleJornada {
 origen_id
 orden
 ocupacion
 cantidad
 }
 Controlador --> ServicioJornada
 ServicioJornada --> Reglas
 ServicioJornada --> Repositorio
 RepositorioPDO ..|> Repositorio
 Reporte --> RepositorioPDO
 ReporteHTML --|> Reporte
 ReporteCSV --|> Reporte
 Cuenta "1" --> "0..*" Jornada : autor
 Jornada "1" --> "1..*" JornadaVersion
 JornadaVersion "1" --> "1..*" Evento
 Jornada "1" --> "0..1" Confirmacion
 Cuenta "1" --> "0..*" Confirmacion
 Confirmacion "1" --> "1..*" DetalleJornada
 Evento "1" --> "0..*" DetalleJornada : origen
```

Cuenta, Jornada, JornadaVersion, Evento, Confirmacion y DetalleJornada son entidades persistidas en MySQL, representadas mediante arreglos en PHP. `UNIQUE(jornada_id)` en confirmacion impide una segunda confirmación y `UNIQUE(clave)` impide reutilizar una clave para otra operación. El detalle conserva los valores usados al calcular.
