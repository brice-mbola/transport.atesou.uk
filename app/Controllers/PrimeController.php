<?php
class PrimeController extends Controller {
  protected $roles = [];   // administrateur seul
  function bareme(){ $err=''; $ok=!empty($_GET['ok']);
    if($this->isPost()){ try{ Prime::saveBareme($_POST,Auth::user()['id']); $this->redirect('prime/bareme',['ok'=>1]); }catch(Throwable $e){ $err=$this->errMsg($e); } }
    $infos=[]; foreach(Prime::baremeInfos() as $i) $infos[$i['fonction']]=$i;
    $j=Database::all('SELECT * FROM transport_prime_journal ORDER BY id DESC LIMIT 40'); $n=Voyage::userNames(array_column($j,'user_id')); foreach($j as &$x) $x['auteur']=$n[$x['user_id']]??'?'; unset($x);
    $this->render('prime/bareme',['err'=>$err,'ok'=>$ok,'bareme'=>Prime::bareme(),'infos'=>$infos,'journal'=>$j]); }
}
