<?php
interface Repositorio {
    public function bloquear(int $id): array;
    public function buscarClave(string $clave): ?array;
    public function guardar(string $sql,array $p=[]): int;
}
class RepositorioPDO implements Repositorio {
    public function __construct(public PDO $conexion) {}
    public function filas(string $sql,array $p=[]): array { $s=$this->conexion->prepare($sql); $s->execute($p); $r=$s->fetchAll(); $s->closeCursor(); return $r; }
    public function fila(string $sql,array $p=[]): ?array { return $this->filas($sql,$p)[0]??null; }
    public function guardar(string $sql,array $p=[]): int { $s=$this->conexion->prepare($sql); $s->execute($p); return $s->rowCount(); }
    public function cuenta(int $id,bool $bloqueo=false): array { return $this->fila('SELECT * FROM cuenta WHERE id=?'.($bloqueo?' FOR UPDATE':''),[$id])??throw new ErrorCaso('Cuenta no autorizada.',403); }
    public function jornada(int $id,bool $bloqueo=false): array { return $this->fila('SELECT * FROM jornada WHERE id=?'.($bloqueo?' FOR UPDATE':''),[$id])??throw new ErrorCaso('Expediente no encontrado.',404); }
    public function bloquear(int $id): array { return $this->jornada($id,true); }
    public function buscarClave(string $clave): ?array { return $this->fila('SELECT * FROM confirmacion WHERE clave=?',[$clave]); }
    public function version(int $id,int $v,bool $bloqueo=false): array {
        $s=$bloqueo?' FOR UPDATE':'';
        $cab=$this->fila('SELECT * FROM jornada_version WHERE jornada_id=? AND version=?'.$s,[$id,$v])??throw new ErrorCaso('Version no encontrada.',409);
        return [$cab,$this->filas('SELECT id,codigo,hora,tipo,cantidad FROM evento WHERE jornada_id=? AND version=? ORDER BY id'.$s,[$id,$v])];
    }
    public function nuevaVersion(int $id,int $v,array $cab,array $filas,string $estado,int $actor): void {
        $this->guardar('INSERT INTO jornada_version VALUES (?,?,?,?,?,?,?,?)',[$id,$v,$cab['fecha'],$cab['nombre'],$cab['limite'],$estado,$actor,date('Y-m-d H:i:s')]);
        foreach($filas as $f) $this->guardar('INSERT INTO evento(jornada_id,version,codigo,hora,tipo,cantidad) VALUES (?,?,?,?,?,?)',[$id,$v,$f['codigo'],$f['hora'],$f['tipo'],$f['cantidad']]);
    }
    public function historial(int $id,int $v,string $accion,int $actor,string $motivo=''): void {
        $this->guardar('INSERT INTO movimiento(jornada_id,version,accion,cuenta_id,fecha,motivo) VALUES (?,?,?,?,?,?)',[$id,$v,$accion,$actor,date('Y-m-d H:i:s'),$motivo]);
    }
    public function resumen(int $actor,int $sede,string $desde,string $hasta): array { return $this->filas('CALL resumen_local(?,?,?,?)',[$actor,$sede,$desde,$hasta]); }
}
