<?php
class App {
  static function run(){
    ini_set('display_errors','0');
    session_set_cookie_params(['httponly'=>true,'samesite'=>'Lax']); session_start();
    $_SESSION['csrf'] ??= bin2hex(random_bytes(16));
    if($_SERVER['REQUEST_METHOD']==='POST' && !hash_equals($_SESSION['csrf'], (string)($_POST['csrf']??''))){ http_response_code(400); exit('Session expirée : rechargez la page.'); }
    [$c,$a] = array_pad(explode('/', trim($_GET['r']??((Auth::user()&&!Auth::can(['convoyeur']))?'compte/index':'voyage/index'),'/')), 2, 'index');
    $cls = ucfirst(preg_replace('/\W/','',$c)).'Controller'; $m = preg_replace('/\W/','',$a);
    if(!class_exists($cls) || $m==='' || $m[0]==='_'){ http_response_code(404); exit('Page introuvable'); }
    $ctl = new $cls;
    if(!is_callable([$ctl,$m])){ http_response_code(404); exit('Page introuvable'); }
    try { $ctl->$m(); }
    catch(Throwable $e){ error_log($e); http_response_code(500); exit('Erreur interne. Consultez les journaux du serveur.'); }
  }
}
