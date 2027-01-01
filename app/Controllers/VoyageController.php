<?php
class VoyageController extends Controller {
  protected $roles = ['convoyeur'];
  function index(){ $err=''; $u=Auth::user(); $adm=Auth::can([]);
    if($adm&&$this->isPost()){ try{ if(isset($_POST['supprimer'])){ Voyage::supprimer((int)$_POST['supprimer'],$u['id']); $this->redirect('voyage/index'); } $this->redirect('voyage/voir',['id'=>Voyage::create($_POST,$u['id'])]); }catch(Throwable $e){ $err=$this->errMsg($e); } }
    $this->render('voyage/index',['err'=>$err,'rows'=>Voyage::all($u),'adm'=>$adm,'camions'=>$adm?Camion::actifs():[],'convoyeurs'=>$adm?Voyage::convoyeurs():[]]); }
  function voir(){ $id=(int)($_GET['id']??0); $u=Auth::user(); $adm=Auth::can([]); $err='';
    if(!Voyage::find($id,$u)) $this->redirect('voyage/index');
    if($this->isPost()){ try{ $a=$_POST['act']??'save';
        if($a==='header'&&$adm) Voyage::updateHeader($id,$_POST);
        elseif($a==='remise'&&$adm){ Voyage::remise($id,(float)$_POST['montant'],$u['id']); $this->flash(Notify::remise($id,(float)$_POST['montant'],$u['id'])); }
        elseif($a==='depense') Voyage::depense($id,(float)$_POST['montant'],$this->post('motif'),$this->post('date_heure'),$u['id']);
        elseif($a==='valider'&&$adm){ Voyage::valider($id,$u['id']); $this->flash(Notify::valide($id,$u['id'])); $this->redirect('voyage/bilan',['id'=>$id]); }
        elseif($a==='eq_add'&&$adm) Prime::ajouter($id,(int)($_POST['employe_id']??0),$this->post('fonction'),$this->post('ajustement'),$this->post('motif'),$u['id']);
        elseif($a==='eq_adj'&&$adm) Prime::ajuster($this->eq($id),$this->post('ajustement'),$this->post('motif'),$u['id']);
        elseif($a==='eq_pay'&&$adm) Prime::payer($this->eq($id),$this->post('montant'),$this->post('source'),$this->post('date_paiement'),$this->post('reference'),$this->post('note'),$this->post('jeton'),$u['id']);
        elseif($a==='eq_cancel'&&$adm) Prime::annuler($this->eq($id),$this->post('motif'),$u['id']);
        elseif($a==='supprimer'&&$adm){ Voyage::supprimer($id,$u['id']); $this->redirect('voyage/index'); }
        else { Voyage::saveEtapes($id,$_POST['e']??[],$adm,$u['id']);
          if(isset($_POST['del'])) Voyage::delEtape($id,(int)$_POST['del']); elseif($a==='add') Voyage::addEtape($id); }
        $this->redirect('voyage/voir',['id'=>$id]);
      }catch(Throwable $e){ $err=$this->errMsg($e); } }
    $v=Voyage::find($id,$u); if(!$v) $this->redirect('voyage/index');
    $this->render('voyage/voir',['v'=>$v,'err'=>$err,'adm'=>$adm,'socs'=>Voyage::societes(),'camions'=>Camion::actifs(),'convoyeurs'=>Voyage::convoyeurs(),'employes'=>$adm&&$v['statut']==='brouillon'?self::listeEmployes($err):[],'bareme'=>Prime::bareme()]); }
  private function eq($id){ $e=(int)($_POST['eq']??0); if(!Database::val('SELECT id FROM transport_equipe WHERE id=? AND voyage_id=?',[$e,$id])) throw new Exception('Prime introuvable pour ce voyage'); return $e; }
  private static function listeEmployes(&$err){ try{ return Prime::employes(); }catch(Throwable $e){ $err=$err?:$e->getMessage(); return []; } }
  function ticket(){ $v=Voyage::bilan((int)($_GET['id']??0),Auth::user()); if(!$v){ http_response_code(404); exit('Voyage introuvable'); }
    include ROOT.'/app/Views/voyage/ticket.php'; }
  function bilan(){ if(!Auth::can([])){ http_response_code(403); $this->render('error',['msg'=>'Réservé à l\'administrateur.']); return; }
    $v=Voyage::bilan((int)($_GET['id']??0),Auth::user()); if(!$v) $this->redirect('voyage/index'); $this->render('voyage/bilan',['v'=>$v]); }
}
