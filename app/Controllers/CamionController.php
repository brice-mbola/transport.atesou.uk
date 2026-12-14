<?php
class CamionController extends Controller {
  protected $roles = [];
  function index(){ $err='';
    if($this->isPost()){ try{ if(isset($_POST['toggle'])) Camion::toggle((int)$_POST['toggle']); else Camion::save($_POST,$_FILES['photo']??null); $this->redirect('camion/index'); }
      catch(Throwable $e){ $err=$this->errMsg($e,'Cette immatriculation existe déjà'); } }
    $edit=isset($_GET['edit'])?Camion::find((int)$_GET['edit']):null; $this->render('camion/index',['err'=>$err,'rows'=>Camion::all(),'edit'=>$edit]); }
}
