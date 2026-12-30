<?php
class Controlador {
    private ServicioJornada $s;
    public function __construct(private RepositorioPDO $r){ $this->s=new ServicioJornada($r); }
    private function ir(string $url='index.php'): never { header('Location: '.$url,true,303); exit; }
    public function ejecutar(): void {
        $a=null;$j=null;$cab=null;$filas=[];$historial=[];$versiones=[];$confirmacion=null;$detalle=[];$listado=[];$reporte=null;$error='';$prueba=null;
        $id=max(0,(int)($_GET['id']??0)); $nuevo=isset($_GET['nuevo']); $laboratorio=isset($_GET['pruebas']);
        $desde=(string)($_GET['desde']??'2026-12-29'); $hasta=(string)($_GET['hasta']??'2026-12-29');
        $mensaje=$_SESSION['mensaje']??''; unset($_SESSION['mensaje']);
        $_SESSION['csrf']??=bin2hex(random_bytes(32)); $csrf=$_SESSION['csrf'];
        try {
            if(isset($_SESSION['cuenta'])) $a=$this->r->cuenta((int)$_SESSION['cuenta']);
            if($_SERVER['REQUEST_METHOD']==='POST') {
                if(!hash_equals($csrf,(string)($_POST['csrf']??''))) throw new ErrorCaso('Formulario vencido. Actualice la pagina.',403);
                $accion=$_POST['accion']??'';
                if($accion==='login') {
                    $cuenta=$this->r->fila('SELECT * FROM cuenta WHERE usuario=?',[(string)($_POST['usuario']??'')]);
                    if(!$cuenta||!password_verify((string)($_POST['clave']??''),$cuenta['clave_hash'])) throw new ErrorCaso('Usuario o contraseña incorrectos.',403);
                    session_regenerate_id(true); $_SESSION['cuenta']=$cuenta['id']; $_SESSION['csrf']=bin2hex(random_bytes(32)); $this->ir();
                }
                if(!$a) throw new ErrorCaso('Inicie sesion.',403);
                if($accion==='salir'){ $_SESSION=[]; session_destroy(); $this->ir(); }
                $id=(int)($_POST['id']??0);$v=(int)($_POST['version']??0);$actor=(int)$a['id'];
                if($accion==='confirmar') {
                    $res=$this->s->confirmar($actor,$id,$v,(string)($_POST['clave_envio']??''),(string)($_POST['huella']??''));
                    $_SESSION['mensaje']=($res['reintento']?'Comprobante recuperado: ':'Jornada cerrada. Comprobante: ').'#'.$res['id']; $this->ir('index.php?id='.$id);
                }
                if($accion==='devolver') { $this->s->devolver($actor,$id,$v,(string)($_POST['motivo']??'')); $_SESSION['mensaje']='Solicitud devuelta para corrección.'; $this->ir('index.php?id='.$id); }
                if($accion==='enviar') {
                    $id=$this->s->enviar($actor,$id,$v,['fecha'=>$_POST['fecha']??'','nombre'=>$_POST['nombre']??'','limite'=>$_POST['limite']??''],(array)($_POST['eventos']??[]));
                    $_SESSION['mensaje']='Solicitud enviada a revisión.'; $this->ir('index.php?id='.$id);
                }
                if($accion==='prueba') {
                    if(!configuracion()['modo_pruebas']||$a['rol']!=='supervisor'||(int)$a['sede_id']!==1) throw new ErrorCaso('Laboratorio no autorizado.',403);
                    require_once __DIR__.'/../pruebas/escenarios.php';
                    $laboratorio=true; $id=0;
                    $caso=(string)($_POST['caso']??'');
                    if(!in_array($caso,['P01','P02','P03','P04','P05','P06','P07','P08','VAR','RF'],true)) throw new ErrorCaso('Prueba desconocida.',409);
                    $prueba=ejecutarCaso($caso);
                } else throw new ErrorCaso('Accion no reconocida.',409);
            }
            if($a&&isset($_GET['csv'])) {
                $rep=new ReporteCSV($this->r); $fil=$rep->filtrar((int)$a['id'],(int)($_GET['sede']??$a['sede_id']),$desde,$hasta);
                header('Content-Type: text/csv; charset=UTF-8');header('Content-Disposition: attachment; filename="resumen-aforo.csv"');echo $rep->renderizar($fil);return;
            }
        } catch(ErrorCaso $e){ http_response_code($e->getCode());$error=$e->getMessage().' (HTTP '.$e->getCode().')'; }
        catch(Throwable $e){http_response_code(500);error_log((string)$e);$error='No se completó la operación (HTTP 500). Revise el registro del servidor.';}
        if($a) {
            try {
                $listado=$this->r->filas('SELECT j.*,v.nombre,v.fecha,v.limite,c.usuario AS autor FROM jornada j JOIN jornada_version v ON v.jornada_id=j.id AND v.version=j.version JOIN cuenta c ON c.id=j.autor_id WHERE j.sede_id=? ORDER BY j.id DESC',[$a['sede_id']]);
                if($id) {
                    $actual=$this->r->jornada($id);$this->s->validarAlcance($a,$actual);$j=$actual;
                    [$cab,$filas]=$this->r->version($id,(int)$j['version']);
                    $historial=$this->r->filas('SELECT m.*,c.usuario FROM movimiento m JOIN cuenta c ON c.id=m.cuenta_id WHERE m.jornada_id=? ORDER BY m.id',[$id]);
                    $versiones=$this->r->filas('SELECT * FROM jornada_version WHERE jornada_id=? ORDER BY version',[$id]);
                    foreach($versiones as &$vr) [, $vr['eventos']]=$this->r->version($id,(int)$vr['version']); unset($vr);
                    $confirmacion=$this->r->fila('SELECT * FROM confirmacion WHERE jornada_id=?',[$id]);
                    if($confirmacion) $detalle=$this->r->filas('SELECT * FROM detalle_jornada WHERE confirmacion_id=? ORDER BY orden',[$confirmacion['id']]);
                }
                if($a['rol']==='auditoria') { $rep=new ReporteHTML($this->r);$reporte=$rep->renderizar($rep->filtrar((int)$a['id'],(int)($_GET['sede']??$a['sede_id']),$desde,$hasta)); }
            } catch(ErrorCaso $e){http_response_code($e->getCode());$error=$e->getMessage().' (HTTP '.$e->getCode().')';}
        }
        require __DIR__.'/../vistas/panel.php';
    }
}
