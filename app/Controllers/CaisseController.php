<?php
class CaisseController extends Controller {
  protected $roles = ['convoyeur'];
  function index(){ $u=Auth::user(); $adm=Auth::can([]); $err=''; $cvs=$adm?Voyage::soldesConvoyeurs():[];
    $cv=$adm?(int)($_GET['cv']??0):(int)$u['id']; if($adm&&!in_array($cv,array_column($cvs,'id'))) $cv=$cvs?(int)$cvs[0]['id']:0;
    if($this->isPost()){ try{ Voyage::retour($adm?(int)($_POST['convoyeur_id']??0):$u['id'],(float)($_POST['montant']??0),$u['id']); $this->redirect('caisse/index',$adm?['cv'=>(int)($_POST['convoyeur_id']??0)]:[]); }catch(Throwable $e){ $err=$this->errMsg($e); } }
    $vs=$cv?Voyage::voyagesDe($cv):[]; $ids=array_column($vs,'id'); $vo=(int)($_GET['vo']??0); if(!in_array($vo,$ids)) $vo=$ids?(int)$ids[0]:0; $pos=$vo?array_search($vo,$ids):false;
    $this->render('caisse/index',['err'=>$err,'adm'=>$adm,'cvs'=>$cvs,'cv'=>$cv,'solde'=>$cv?Voyage::soldeConvoyeur($cv):0,'vs'=>$vs,'pos'=>$pos,'vo'=>$vo?Voyage::caisseVoyage($vo,$cv):null]); }
}
