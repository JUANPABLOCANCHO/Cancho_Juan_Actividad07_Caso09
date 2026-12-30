<?php
abstract class Reporte {
    public function __construct(protected RepositorioPDO $r) {}
    public function filtrar(int $actor,int $sede,string $desde,string $hasta): array {
        $a=$this->r->cuenta($actor);
        if($a['rol']!=='auditoria'||(int)$a['sede_id']!==$sede) throw new ErrorCaso('Reporte fuera de su permiso.',403);
        Reglas::fecha($desde); Reglas::fecha($hasta); if($desde>$hasta) throw new ErrorCaso('Rango de fechas incorrecto.',409);
        return $this->r->resumen($actor,$sede,$desde,$hasta);
    }
    public static function totales(array $filas): array { return ['jornadas'=>count($filas),'picos'=>array_sum(array_column($filas,'pico')),'saldos'=>array_sum(array_column($filas,'saldo_final'))]; }
    abstract public function renderizar(array $filas): string;
}
class ReporteHTML extends Reporte {
    public function renderizar(array $filas): string {
        $h=fn($v)=>htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');
        $s='<div class="tabla"><table><thead><tr>'; foreach(['Sede','Jornada','Fecha','Nombre','Limite','Pico','Primera hora','Saldo','Rama'] as $t) $s.='<th>'.$t.'</th>'; $s.='</tr></thead><tbody>';
        foreach($filas as $f){$s.='<tr>'; foreach(['sede','jornada','fecha','nombre','limite','pico','primera_hora','saldo_final','rama'] as $k) $s.='<td>'.$h($f[$k]).'</td>'; $s.='</tr>';}
        $t=self::totales($filas); return $s.'</tbody><tfoot><tr><th colspan="5">Total: '.$t['jornadas'].' jornadas</th><th>'.$t['picos'].'</th><th></th><th>'.$t['saldos'].'</th><th></th></tr></tfoot></table></div>';
    }
}
class ReporteCSV extends Reporte {
    public function renderizar(array $filas): string {
        $f=fopen('php://temp','r+'); fputcsv($f,['sede','jornada','fecha','nombre','limite','pico','primera_hora','saldo_final','rama'],',','"','');
        foreach($filas as $r){$v=[];foreach(['sede','jornada','fecha','nombre','limite','pico','primera_hora','saldo_final','rama'] as $k){$x=$r[$k]; if(is_string($x)&&preg_match('/^[=+@\-\t\r]/',$x))$x="'".$x; $v[]=$x;} fputcsv($f,$v,',','"','');}
        $t=self::totales($filas); fputcsv($f,['TOTAL',$t['jornadas'],'','','',$t['picos'],'',$t['saldos'],''],',','"',''); rewind($f); $s=stream_get_contents($f); fclose($f); return $s;
    }
}
