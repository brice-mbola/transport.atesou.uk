<?php
class CreditController extends Controller {
  protected $roles = [];
  function index(){ $err='';
    if($this->isPost()&&isset($_POST['pay'])){ try{ Credit::pay((int)$_POST['id'],(float)$_POST['montant'],$_POST['mode']??'',trim($_POST['reference']??''),Auth::user()['id']); $this->redirect('credit/index'); }catch(Throwable $e){ $err=$this->errMsg($e); } }
    $this->render('credit/index',['err'=>$err,'rows'=>Credit::due()]); }
}
