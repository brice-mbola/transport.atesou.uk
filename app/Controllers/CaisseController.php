<?php
class CaisseController extends Controller {
  protected $roles = ['convoyeur'];
  function index(){ $u=Auth::user(); $adm=Auth::can([]); $err='';
    if($this->isPost()){ try{ Voyage::retour($adm?(int)($_POST['convoyeur_id']??0):$u['id'],(float)($_POST['montant']??0),$u['id']); $this->redirect('caisse/index'); }catch(Throwable $e){ $err=$this->errMsg($e); } }
    $this->render('caisse/index',['err'=>$err,'adm'=>$adm,'soldes'=>$adm?Voyage::soldesConvoyeurs():[],'solde'=>$adm?0:Voyage::soldeConvoyeur($u['id']),'rows'=>Voyage::mouvements($adm?null:$u['id'])]); }
}
