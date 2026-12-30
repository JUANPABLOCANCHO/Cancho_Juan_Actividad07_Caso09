<?php
date_default_timezone_set('America/Lima');
function configuracion(): array {
    $c=require __DIR__.'/../config/ejemplo.php';
    $local=__DIR__.'/../config/local.php';
    return is_file($local)?array_replace($c,require $local):$c;
}
function conectar(?string $base=null): PDO {
    $c=configuracion();
    return new PDO('mysql:host='.$c['host'].';port='.$c['port'].';dbname='.($base??$c['database']).';charset=utf8mb4',$c['user'],$c['password'],[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,PDO::ATTR_EMULATE_PREPARES=>false]);
}
function cargarClases(): void {
    $f=__DIR__.'/../vendor/autoload.php';
    if(!is_file($f)) throw new RuntimeException('Ejecute composer install.');
    require_once $f;
}
