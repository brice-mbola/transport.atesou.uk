<?php
abstract class Controller {
  protected $roles = ['comptable'];   // null = tout utilisateur connecté ; [] = administrateur seul
  protected $public = false;
  function __construct(){
    if($this->public) return;
    if(!Auth::user()) $this->redirect('auth/login');
    if($this->roles!==null && !Auth::can($this->roles)){ http_response_code(403); $this->render('error',['msg'=>'Accès refusé pour votre rôle.']); exit; } }
  protected function render($view,$data=[]){ extract($data); ob_start(); include ROOT."/app/Views/$view.php"; $content=ob_get_clean(); include ROOT.'/app/Views/layout.php'; }
  protected function renderPlain($view,$data=[]){ extract($data); ob_start(); include ROOT."/app/Views/$view.php"; $content=ob_get_clean(); include ROOT.'/app/Views/print.php'; }
  protected function redirect($r,$q=[]){ header('Location: '.u($r,$q)); exit; }
  protected function flash($r){ if(is_array($r)) $_SESSION['flash']=$r; }   // [niveau, message] affiché une fois
  protected function isPost(){ return $_SERVER['REQUEST_METHOD']==='POST'; }
  protected function post($k){ return is_string($_POST[$k]??null) ? trim($_POST[$k]) : ''; }
  protected function errMsg(Throwable $e,$dup='Cet enregistrement existe déjà'){
    if($e instanceof PDOException) return $e->getCode()==23000 ? $dup : 'Erreur base de données';
    return $e->getMessage(); }
}
