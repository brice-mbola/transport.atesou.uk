<?php
class AuthController extends Controller {
  protected $public = true;
  function login(){ $err=''; $vide=User::count()===0;
    if($this->isPost()){ $l=$this->post('login'); $p=(string)($_POST['mdp']??'');
      try{
        if($vide){ if($l===''||strlen($p)<8) throw new Exception('Identifiant requis et mot de passe de 8 caractères minimum'); User::create($l,$l,$p,'admin'); $vide=false; }
        if(Auth::attempt($l,$p)) $this->redirect(Auth::can(['convoyeur'])?'voyage/index':'compte/index');
        $err='Identifiant ou mot de passe incorrect';
      }catch(Throwable $e){ $err=$this->errMsg($e); } }
    $this->render('auth/login',compact('err','vide')); }
  function logout(){ Auth::logout(); $this->redirect('auth/login'); }
}
