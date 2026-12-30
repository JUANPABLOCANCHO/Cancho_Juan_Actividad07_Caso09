<?php
require_once __DIR__.'/../src/bootstrap.php'; cargarClases();
const BASE_PRUEBAS='aforo_caso09_pruebas';
function reiniciar(): RepositorioPDO {
    if(configuracion()['database']===BASE_PRUEBAS) throw new RuntimeException('Utilice la base principal para acceder al laboratorio.');
    $db=conectar('information_schema');$db->exec('DROP DATABASE IF EXISTS '.BASE_PRUEBAS);$db->exec('CREATE DATABASE '.BASE_PRUEBAS.' CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
    $db=conectar(BASE_PRUEBAS);
    foreach(['01-esquema.sql','02-datos.sql'] as $f) foreach(explode(';',file_get_contents(__DIR__.'/../sql/'.$f)) as $q){$q=trim($q);if($q!==''&&!preg_match('/^(CREATE DATABASE|USE )/i',$q))$db->exec($q);}
    $s=file_get_contents(__DIR__.'/../sql/03-resumen.sql');$i=strpos($s,'CREATE PROCEDURE');$f=strpos($s,'END$$',$i);$db->exec(substr($s,$i,$f-$i+3));return new RepositorioPDO($db);
}
function peticion(RepositorioPDO $r,int $id=1,int $v=1): array {[$c,$f]=$r->version($id,$v);return [bin2hex(random_bytes(16)),Reglas::huella($v,$c,$f)];}
function fotoBD(RepositorioPDO $r): string { $datos=[];foreach(['sede','cuenta','jornada','jornada_version','evento','confirmacion','detalle_jornada','movimiento'] as $t)$datos[$t]=$r->filas('SELECT * FROM '.$t.' ORDER BY '.($t==='jornada_version'?'jornada_id,version':'id'));return json_encode($datos,JSON_THROW_ON_ERROR); }
function esperarCodigo(callable $f,int $codigo): void {try{$f();}catch(ErrorCaso $e){if($e->getCode()===$codigo)return;throw $e;}throw new RuntimeException('No se obtuvo HTTP '.$codigo);}
function resumenCentro(RepositorioPDO $r): array{return (new ReporteHTML($r))->filtrar(3,1,'2026-12-29','2026-12-29');}
function comprobar(bool $cond,string $texto,array &$lineas): void {if(!$cond)throw new RuntimeException($texto);$lineas[]='OK '.$texto;}
