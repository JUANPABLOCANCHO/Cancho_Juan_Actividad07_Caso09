<?php
class ErrorCaso extends RuntimeException {}
class Reglas {
    public static function entero($valor,int $max=1000000): int {
        $n=filter_var($valor,FILTER_VALIDATE_INT,['options'=>['min_range'=>1,'max_range'=>$max]]);
        if($n===false) throw new ErrorCaso('Ingrese una cantidad entera positiva (maximo '.$max.').',409);
        return $n;
    }
    public static function fecha(string $valor): string {
        $f=DateTimeImmutable::createFromFormat('!Y-m-d',$valor);
        if(!$f || $f->format('Y-m-d')!==$valor) throw new ErrorCaso('Fecha no valida.',409);
        return $valor;
    }
    public static function eventos(array $filas): array {
        if(!$filas || count($filas)>200) throw new ErrorCaso('Registre de 1 a 200 eventos.',409);
        $codigos=[]; $entrada=false; $datos=[];
        foreach($filas as $f) {
            $codigo=trim((string)($f['codigo']??'')); $hora=(string)($f['hora']??''); $tipo=$f['tipo']??'';
            if(!preg_match('/^[A-Za-z0-9_-]{1,30}$/D',$codigo)||isset($codigos[$codigo])) throw new ErrorCaso('Codigo vacio, invalido o repetido.',409);
            if(preg_match('/^\d{2}:\d{2}$/D',$hora)) $hora.=':00';
            if(!preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d:[0-5]\d$/D',$hora)||!in_array($tipo,['Entrada','Salida'],true)) throw new ErrorCaso('Hora o tipo de evento invalido.',409);
            $codigos[$codigo]=true; $entrada=$entrada||$tipo==='Entrada';
            $fila=['codigo'=>$codigo,'hora'=>$hora,'tipo'=>$tipo,'cantidad'=>self::entero($f['cantidad']??null)];
            if(isset($f['id'])) $fila['id']=(int)$f['id'];
            $datos[]=$fila;
        }
        if(!$entrada) throw new ErrorCaso('Debe existir al menos una entrada.',409);
        usort($datos,fn($a,$b)=>strcmp($a['hora'],$b['hora']) ?: (($a['tipo']==='Salida'?0:1)<=>($b['tipo']==='Salida'?0:1)) ?: strcmp($a['codigo'],$b['codigo']));
        return $datos;
    }
    public static function calcular($limite,array $filas): array {
        $limite=self::entero($limite); $filas=self::eventos($filas); $saldo=0; $pico=0; $hora='';
        foreach($filas as &$f) {
            $saldo+=($f['tipo']==='Entrada'?1:-1)*$f['cantidad'];
            if($saldo<0) throw new ErrorCaso('Saldo negativo en '.$f['codigo'].' ('.$f['hora'].').',409);
            if($saldo>$limite) throw new ErrorCaso('Se supera el aforo en '.$f['codigo'].' ('.$f['hora'].').',409);
            if($saldo>$pico) { $pico=$saldo; $hora=$f['hora']; }
            $f['ocupacion']=$saldo;
        } unset($f);
        return ['pico'=>$pico,'primera_hora'=>$hora,'saldo_final'=>$saldo,'rama'=>$pico===$limite?'Aforo completo':'Con margen','detalle'=>$filas];
    }
    public static function huella(int $version,array $cab,array $filas): string {
        // Incluye los valores que se mostraron al supervisor, incluso si no son confirmables.
        $datos=[]; foreach($filas as $f) $datos[]=[(int)($f['id']??0),(string)$f['codigo'],(string)$f['hora'],(string)$f['tipo'],(int)$f['cantidad']];
        usort($datos,fn($a,$b)=>$a[0]<=>$b[0]);
        return hash('sha256',json_encode([$version,$cab['fecha'],$cab['nombre'],(int)$cab['limite'],$datos],JSON_THROW_ON_ERROR));
    }
}
