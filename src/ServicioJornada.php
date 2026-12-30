<?php
class ServicioJornada {
    public function __construct(private RepositorioPDO $r) {}
    public function validarAlcance(array $a,array $j): void {
        if((int)$a['sede_id']!==(int)$j['sede_id']) throw new ErrorCaso('No tiene acceso a esta sede.',403);
    }
    private function supervisor(array $a,array $j): void {
        $this->validarAlcance($a,$j);
        if($a['rol']!=='supervisor'||(int)$a['id']===(int)$j['autor_id']) throw new ErrorCaso('Se requiere otro autor y rol supervisor.',403);
    }
    private function vigente(array $j,int $v,string $estado): void {
        if((int)$j['version']!==$v||$j['estado']!==$estado) throw new ErrorCaso('La version o el estado cambio. Actualice el expediente.',409);
    }
    private function transaccion(callable $op) {
        $db=$this->r->conexion; $db->beginTransaction();
        try { $resultado=$op(); $db->commit(); return $resultado; }
        catch(Throwable $e) { if($db->inTransaction()) $db->rollBack(); if($e instanceof PDOException && ($e->errorInfo[1]??0)===1062) throw new ErrorCaso('Clave o confirmacion duplicada.',409); throw $e; }
    }
    public function confirmar(int $actor,int $id,int $v,string $clave,string $huella): array {
        $this->supervisor($this->r->cuenta($actor),$this->r->jornada($id));
        if(!preg_match('/^[a-f0-9]{32}$/D',$clave)||!preg_match('/^[a-f0-9]{64}$/D',$huella)) throw new ErrorCaso('Clave o huella invalida.',409);
        return $this->transaccion(function()use($actor,$id,$v,$clave,$huella){
            $a=$this->r->cuenta($actor,true); $j=$this->r->bloquear($id); $this->supervisor($a,$j);
            $prev=$this->r->buscarClave($clave);
            if($prev){
                if((int)$prev['cuenta_id']!==$actor||(int)$prev['jornada_id']!==$id||(int)$prev['version_origen']!==$v||!hash_equals($prev['huella'],$huella)) throw new ErrorCaso('Clave reutilizada con datos distintos.',409);
                return ['id'=>(int)$prev['id'],'pico'=>(int)$prev['pico'],'primera_hora'=>$prev['primera_hora'],'saldo_final'=>(int)$prev['saldo_final'],'rama'=>$prev['rama'],'reintento'=>true];
            }
            $this->vigente($j,$v,'En revision'); [$cab,$filas]=$this->r->version($id,$v,true);
            if(!hash_equals(Reglas::huella($v,$cab,$filas),$huella)) throw new ErrorCaso('Los datos cambiaron. Consulte otra vez.',409);
            $res=Reglas::calcular($cab['limite'],$filas);
            $this->r->guardar('INSERT INTO confirmacion(jornada_id,version_origen,clave,huella,cuenta_id,fecha,nombre,limite,pico,primera_hora,saldo_final,rama,registrado) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)',[$id,$v,$clave,$huella,$actor,$cab['fecha'],$cab['nombre'],$cab['limite'],$res['pico'],$res['primera_hora'],$res['saldo_final'],$res['rama'],date('Y-m-d H:i:s')]);
            $comprobante=(int)$this->r->conexion->lastInsertId();
            foreach($res['detalle'] as $i=>$f) $this->r->guardar('INSERT INTO detalle_jornada(confirmacion_id,origen_id,orden,codigo,hora,tipo,cantidad,ocupacion) VALUES (?,?,?,?,?,?,?,?)',[$comprobante,$f['id'],$i+1,$f['codigo'],$f['hora'],$f['tipo'],$f['cantidad'],$f['ocupacion']]);
            $this->r->nuevaVersion($id,$v+1,$cab,$filas,'Confirmado',$actor);
            $this->r->guardar("UPDATE jornada SET version=?,estado='Confirmado' WHERE id=?",[$v+1,$id]);
            $this->r->historial($id,$v+1,'Confirmacion',$actor);
            return ['id'=>$comprobante,'pico'=>$res['pico'],'primera_hora'=>$res['primera_hora'],'saldo_final'=>$res['saldo_final'],'rama'=>$res['rama'],'reintento'=>false];
        });
    }
    public function devolver(int $actor,int $id,int $v,string $motivo): void {
        $motivo=trim($motivo); if($motivo===''||strlen($motivo)>250) throw new ErrorCaso('Ingrese un motivo (maximo 250 bytes).',409);
        $this->transaccion(function()use($actor,$id,$v,$motivo){
            $a=$this->r->cuenta($actor,true); $j=$this->r->bloquear($id); $this->supervisor($a,$j); $this->vigente($j,$v,'En revision');
            [$cab,$filas]=$this->r->version($id,$v,true);
            $this->r->nuevaVersion($id,$v+1,$cab,$filas,'Por corregir',$actor);
            $this->r->guardar("UPDATE jornada SET version=?,estado='Por corregir' WHERE id=?",[$v+1,$id]);
            $this->r->historial($id,$v+1,'Devolucion',$actor,$motivo);
        });
    }
    public function enviar(int $actor,int $id,int $v,array $cab,array $filas): int {
        return $this->transaccion(function()use($actor,$id,$v,$cab,$filas){
            $a=$this->r->cuenta($actor,true); if($a['rol']!=='operador') throw new ErrorCaso('Solo el operador envia solicitudes.',403);
            if($id){ $j=$this->r->bloquear($id); $this->validarAlcance($a,$j); if((int)$j['autor_id']!==$actor) throw new ErrorCaso('Solo el autor puede corregir.',403); $this->vigente($j,$v,'Por corregir'); }
            elseif($v!==0) throw new ErrorCaso('Version inicial incorrecta.',409);
            $nombre=trim((string)($cab['nombre']??'')); if($nombre===''||strlen($nombre)>100) throw new ErrorCaso('Ingrese nombre de jornada.',409);
            $cab=['fecha'=>Reglas::fecha((string)($cab['fecha']??'')),'nombre'=>$nombre,'limite'=>Reglas::entero($cab['limite']??null)];
            $res=Reglas::calcular($cab['limite'],$filas);
            if(!$id){ $this->r->guardar("INSERT INTO jornada(sede_id,autor_id,version,estado) VALUES (?,?,1,'En revision')",[$a['sede_id'],$actor]); $id=(int)$this->r->conexion->lastInsertId(); }
            $this->r->nuevaVersion($id,$v+1,$cab,$res['detalle'],'En revision',$actor);
            $this->r->guardar("UPDATE jornada SET version=?,estado='En revision' WHERE id=?",[$v+1,$id]);
            $this->r->historial($id,$v+1,'Envio',$actor); return $id;
        });
    }
}
