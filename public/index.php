<?php
require __DIR__.'/../src/bootstrap.php';
try {
    cargarClases();
    session_name('AFORO09');session_set_cookie_params(['httponly'=>true,'samesite'=>'Lax']);session_start();
    (new Controlador(new RepositorioPDO(conectar())))->ejecutar();
} catch(Throwable $e) { http_response_code(500); error_log((string)$e); echo 'No se pudo iniciar el sistema. Revise Composer, MySQL y config/ejemplo.php.'; }
