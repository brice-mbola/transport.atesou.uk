<?php
class Voyage {
  static function numero($v){ return 'V-'.substr($v['date'],0,4).'-'.str_pad($v['id'],5,'0',STR_PAD_LEFT); }
  // --- données de la base gestion (utilisateurs, clients)
  static function userNames($ids){ $ids=array_values(array_unique(array_map('intval',$ids))); if(!$ids) return []; $m=[];
    foreach(Gestion::all('SELECT id,nom FROM users WHERE id IN ('.implode(',',array_fill(0,count($ids),'?')).')',$ids) as $r) $m[$r['id']]=$r['nom']; return $m; }
  static function tiersInfo($ids){ $ids=array_values(array_unique(array_filter(array_map('intval',$ids)))); if(!$ids) return []; $m=[];
    foreach(Gestion::all('SELECT id,nom,occasionnel FROM tiers WHERE id IN ('.implode(',',array_fill(0,count($ids),'?')).')',$ids) as $r) $m[$r['id']]=$r; return $m; }
  static function convoyeurs(){ return Gestion::all("SELECT id,nom FROM users WHERE role='convoyeur' AND actif=1 ORDER BY nom"); }
  static function societes(){ return Gestion::all("SELECT id,nom FROM tiers WHERE type='client' AND categorie='transport' AND occasionnel=0 ORDER BY nom"); }
  static function autre(){ $id=Gestion::val("SELECT id FROM tiers WHERE occasionnel=1 AND type='client'"); if(!$id) $id=Gestion::run("INSERT INTO tiers(nom,type,categorie,occasionnel) VALUES('Autre','client','vente_simple',1)"); return (int)$id; }
  // --- base transport
  static function open($id){ $v=Database::one('SELECT * FROM transport_voyages WHERE id=? FOR UPDATE',[$id]); if(!$v||$v['statut']!=='brouillon') throw new Exception('Voyage introuvable ou déjà validé'); return $v; }
  static function sums($id){ return Database::one("SELECT COALESCE(SUM(IF(type='remise',montant,0)),0) remis,COALESCE(SUM(IF(type='report',montant,0)),0) report,COALESCE(SUM(IF(type='depense',montant,0)),0) depense,COALESCE(SUM(IF(type='transfert',montant,0)),0) transfert,COALESCE(SUM(IF(type='encaissement',montant,0)),0) encaisse,COALESCE(SUM(IF(type='retour',montant,0)),0) retour FROM transport_caisse WHERE voyage_id=?",[$id]); }
  static function txInfo($ids){ $ids=array_values(array_unique(array_filter(array_map('intval',$ids)))); if(!$ids) return []; $m=[];
    foreach(Gestion::all('SELECT id,montant,paye,statut,echeance FROM transactions WHERE id IN ('.implode(',',array_fill(0,count($ids),'?')).')',$ids) as $r) $m[$r['id']]=$r; return $m; }
  static function applyReport($cv,$vid,$uid){   // reporte sur un voyage le reste non utilisé des voyages précédents du convoyeur
    $p=(float)Database::val("SELECT COALESCE(SUM(CASE WHEN k.type='transfert' THEN k.montant WHEN k.type='report' THEN -k.montant ELSE 0 END),0) FROM transport_caisse k JOIN transport_voyages v ON v.id=k.voyage_id WHERE v.convoyeur_id=?",[$cv]);
    if($p>0.001) Database::run("INSERT INTO transport_caisse(voyage_id,type,montant,motif,date_heure,user_id) VALUES(?,'report',?,'Report du voyage précédent',NOW(),?)",[$vid,$p,$uid]); }
  // Solde reporté : argent de déplacement non utilisé des voyages précédents du même convoyeur
  static function report($cv,$id){ return (float)Database::val("SELECT COALESCE(SUM(IF(k.type IN ('depense','retour'),-k.montant,k.montant)),0) FROM transport_caisse k JOIN transport_voyages w ON w.id=k.voyage_id WHERE w.convoyeur_id=? AND w.id<?",[$cv,$id]); }
  static function all($u){ $w=$u['role']==='admin'?'':' WHERE v.convoyeur_id='.(int)$u['id']." AND v.statut='brouillon'";
    $r=Database::all("SELECT v.*,c.immatriculation,(SELECT COUNT(*) FROM transport_etapes e WHERE e.voyage_id=v.id) n,(SELECT COALESCE(SUM(IF(k.type IN ('remise','report','encaissement'),k.montant,-k.montant)),0) FROM transport_caisse k JOIN transport_voyages w ON w.id=k.voyage_id WHERE w.convoyeur_id=v.convoyeur_id AND w.id<=v.id) solde FROM transport_voyages v JOIN transport_camions c ON c.id=v.camion_id$w ORDER BY v.date DESC,v.id DESC");
    $n=self::userNames(array_column($r,'convoyeur_id')); foreach($r as &$v){ $v['numero']=self::numero($v); $v['convoyeur']=$n[$v['convoyeur_id']]??'?'; } return $r; }
  static function find($id,$u){
    $v=Database::one('SELECT v.*,c.immatriculation,c.designation,c.photo FROM transport_voyages v JOIN transport_camions c ON c.id=v.camion_id WHERE v.id=?',[$id]);
    if(!$v) return null; if($u['role']!=='admin' && !($v['convoyeur_id']==$u['id'] && $v['statut']==='brouillon')) return null;
    $v['numero']=self::numero($v);
    $v['etapes']=Database::all('SELECT * FROM transport_etapes WHERE voyage_id=? ORDER BY ordre,id',[$id]);
    $ti=self::tiersInfo(array_column($v['etapes'],'societe_id'));
    foreach($v['etapes'] as &$e){ $t=$ti[$e['societe_id']]??null; $e['societe']=$t['nom']??null; $e['occasionnel']=$t['occasionnel']??null; } unset($e);
    $tids=array_values(array_filter(array_column($v['etapes'],'transaction_id')));
    if($tids){ $gm=[]; foreach(Gestion::all('SELECT id,paye FROM transactions WHERE id IN ('.implode(',',array_fill(0,count($tids),'?')).')',$tids) as $r) $gm[$r['id']]=$r['paye'];
      foreach($v['etapes'] as &$e) if($e['transaction_id']&&isset($gm[$e['transaction_id']])) $e['fret_paye']=$gm[$e['transaction_id']]; unset($e); }
    $v['lignes']=Database::all('SELECT * FROM transport_caisse WHERE voyage_id=? ORDER BY date_heure,id',[$id]);
    $n=self::userNames(array_merge([$v['convoyeur_id']],array_column($v['lignes'],'user_id')));
    $v['convoyeur']=$n[$v['convoyeur_id']]??'?'; foreach($v['lignes'] as &$l) $l['auteur']=$n[$l['user_id']]??'?'; unset($l);
    $s=self::sums($id); $v['remis']=(float)$s['remis']; $v['depense']=(float)$s['depense']; $v['report']=self::report($v['convoyeur_id'],$v['id']); $v['encaisse']=(float)$s['encaisse']; $v['retour']=(float)$s['retour']; $v['solde']=$v['report']+$v['remis']+$v['encaisse']-$v['depense']-$v['retour']; $v['equipe']=Prime::deVoyage($id); return $v; }
  private static function checkHead($p){ $d=$p['date']??''; $cam=(int)($p['camion_id']??0); $cv=(int)($p['convoyeur_id']??0);
    if(!strtotime($d)) throw new Exception('Date invalide');
    if(!Database::val('SELECT id FROM transport_camions WHERE id=? AND actif=1',[$cam])) throw new Exception('Choisissez un camion');
    if(!Gestion::val("SELECT id FROM users WHERE id=? AND role='convoyeur' AND actif=1",[$cv])) throw new Exception('Choisissez un convoyeur');
    return [$d,$cam,$cv]; }
  static function create($p,$uid){ [$d,$cam,$cv]=self::checkHead($p);
    return Database::tx(function() use($d,$cam,$cv,$uid){ $id=Database::run('INSERT INTO transport_voyages(date,camion_id,convoyeur_id,cree_par) VALUES(?,?,?,?)',[$d,$cam,$cv,$uid]);
      for($i=1;$i<=2;$i++) Database::run('INSERT INTO transport_etapes(voyage_id,ordre) VALUES(?,?)',[$id,$i]); return $id; }); }
  static function updateHeader($id,$p){ [$d,$cam,$cv]=self::checkHead($p);
    Database::tx(function() use($id,$d,$cam,$cv){ self::open($id); Database::run('UPDATE transport_voyages SET date=?,camion_id=?,convoyeur_id=? WHERE id=?',[$d,$cam,$cv,$id]); }); }
  static function saveEtapes($id,$rows,$admin,$uid=0){
    $sid=[]; foreach($rows as $eid=>$e){ $soc=$e['societe_id']??'';
      $sid[$eid]=($soc==='autre')?self::autre():($soc!==''?((int)Gestion::val("SELECT id FROM tiers WHERE id=? AND type='client' AND categorie='transport' AND occasionnel=0",[(int)$soc])?:null):null); }
    Database::tx(function() use($id,$rows,$admin,$sid,$uid){ self::open($id);
      foreach($rows as $eid=>$e){ if(!Database::val('SELECT id FROM transport_etapes WHERE id=? AND voyage_id=?',[(int)$eid,$id])) continue;
        $lc=trim($e['lieu_chargement']??'')?:null; $ld=trim($e['lieu_dechargement']??'')?:null;
        if($admin){ $m=function($k) use($e){ return max(0,round((float)($e[$k]??0),2)); };
          $old=Database::one('SELECT ordre,fret,tonnage_kg,avance_caisse_id FROM transport_etapes WHERE id=? FOR UPDATE',[(int)$eid]); $ton=$m('tonnage_kg'); $tar=$m('tarif_kg'); $av=$m('avance');
          if($ton>0&&$tar>0) $fret=round($ton*$tar,2); elseif($ton==0&&$tar==0&&$old['tonnage_kg']===null) $fret=(float)$old['fret']; else $fret=0.0;   // fret = tonnage (kg) x tarif (Ar/kg) ; ancien fret conservé tant que le tonnage n'est pas saisi
          if($av>$fret+0.001) throw new Exception('Déplacement '.$old['ordre'].' : l\'avance ('.nb($av).') dépasse le fret facturé ('.nb($fret).')');
          if($av>0&&!$sid[$eid]) throw new Exception('Déplacement '.$old['ordre'].' : choisissez la société (ou Autre) qui verse l\'avance');
          Database::run('UPDATE transport_etapes SET deplacement=?,gasoil=?,docker=?,tonnage_kg=?,tarif_kg=?,fret=?,avance=?,fret_paye=?,echeance=?,lieu_chargement=?,societe_id=?,lieu_dechargement=? WHERE id=?',[$m('deplacement'),$m('gasoil'),$m('docker'),$ton>0?$ton:null,$tar>0?$tar:null,$fret,$av,$av,($e['echeance']??'')?:null,$lc,$sid[$eid],$ld,(int)$eid]);
          self::ajusterAvance($id,(int)$eid,(int)$old['ordre'],$av,$old['avance_caisse_id'],$uid);
        } else Database::run('UPDATE transport_etapes SET lieu_chargement=?,societe_id=?,lieu_dechargement=? WHERE id=?',[$lc,$sid[$eid],$ld,(int)$eid]); } }); }
  // L'avance du client est remise en espèces au convoyeur : entrée immédiate dans sa caisse de déplacement (une seule ligne par déplacement, ajustée si le montant change)
  private static function ajusterAvance($vid,$eid,$ordre,$av,$cid,$uid){
    if($av>0){ $motif='Avance client — déplacement '.$ordre;
      if($cid) Database::run("UPDATE transport_caisse SET montant=?,motif=? WHERE id=? AND voyage_id=? AND type='encaissement'",[$av,$motif,$cid,$vid]);
      else { $c=Database::run("INSERT INTO transport_caisse(voyage_id,type,montant,motif,date_heure,user_id) VALUES(?,'encaissement',?,?,NOW(),?)",[$vid,$av,$motif,$uid]); Database::run('UPDATE transport_etapes SET avance_caisse_id=? WHERE id=?',[$c,$eid]); } }
    elseif($cid){ Database::run("DELETE FROM transport_caisse WHERE id=? AND voyage_id=? AND type='encaissement'",[$cid,$vid]); Database::run('UPDATE transport_etapes SET avance_caisse_id=NULL WHERE id=?',[$eid]); }
    $v=Database::one('SELECT convoyeur_id FROM transport_voyages WHERE id=?',[$vid]); $s=self::sums($vid);
    if(self::report($v['convoyeur_id'],$vid)+$s['remis']+$s['encaisse']-$s['depense']-$s['retour']<-0.001) throw new Exception('Avance non modifiable : la caisse du convoyeur deviendrait négative (des dépenses ont déjà été saisies)'); }
  static function addEtape($id){ Database::tx(function() use($id){ self::open($id); $n=Database::val('SELECT COALESCE(MAX(ordre),0)+1 FROM transport_etapes WHERE voyage_id=?',[$id]); Database::run('INSERT INTO transport_etapes(voyage_id,ordre) VALUES(?,?)',[$id,$n]); }); }
  static function delEtape($id,$eid){ Database::tx(function() use($id,$eid){ self::open($id);
      if((float)Database::val('SELECT avance FROM transport_etapes WHERE id=? AND voyage_id=?',[$eid,$id])>0) throw new Exception('Mettez d\'abord l\'avance à 0 avant de supprimer ce déplacement'); Database::run('DELETE FROM transport_etapes WHERE id=? AND voyage_id=?',[$eid,$id]); }); }
  static function remise($id,$m,$uid){ $m=round($m,2); if($m<=0) throw new Exception('Montant invalide');
    Tx::both(function() use($id,$m,$uid){ $v=self::open($id);
      if(Caisse::solde('especes')<$m-0.001) throw new Exception('Solde insuffisant en caisse espèces : '.nb(Caisse::solde('especes')));
      Database::run("INSERT INTO transport_caisse(voyage_id,type,montant,motif,date_heure,user_id) VALUES(?,'remise',?,?,NOW(),?)",[$id,$m,'Remise d\'argent',$uid]);
      Caisse::move('sortie',$m,'Remise voyage '.self::numero($v),$uid); }); }
  static function depense($id,$m,$motif,$dh,$uid){ $m=round($m,2); $motif=trim($motif); $dh=str_replace('T',' ',$dh); if(strlen($dh)===16) $dh.=':00';
    if($m<=0||$motif===''||!strtotime($dh)) throw new Exception('Date et heure, motif et somme sont obligatoires');
    Database::tx(function() use($id,$m,$motif,$dh,$uid){ $v=self::open($id); $s=self::sums($id); $dispo=self::report($v['convoyeur_id'],$id)+$s['remis']+$s['encaisse']-$s['depense']-$s['retour'];
      if($m>$dispo+0.001) throw new Exception('Solde de la caisse de déplacement insuffisant : '.nb($dispo));
      Database::run("INSERT INTO transport_caisse(voyage_id,type,montant,motif,date_heure,user_id) VALUES(?,'depense',?,?,?,?)",[$id,$m,mb_substr($motif,0,190),$dh,$uid]); }); }
  static function valider($id,$uid){
    Tx::both(function() use($id,$uid){ $v=self::open($id); $lib=self::numero($v);
      $et=Database::all('SELECT * FROM transport_etapes WHERE voyage_id=? ORDER BY ordre',[$id]); if(!$et) throw new Exception('Ajoutez au moins une étape');
      $ti=self::tiersInfo(array_column($et,'societe_id'));
      foreach($et as $e) if($e['fret']>0&&!$e['societe_id']) throw new Exception('Étape '.$e['ordre'].' : choisissez la société (ou Autre) pour le fret');
      foreach($et as $e) if($e['fret']>0){
        $cash=!empty($ti[$e['societe_id']]['occasionnel']);
        $txt=mb_substr("Transport $lib — étape ".$e['ordre'].' ('.($e['lieu_chargement']?:'?').' → '.($e['lieu_dechargement']?:'?').')',0,200);
        if($cash){
          if($e['fret']-$e['avance']>0.001) Database::run("INSERT INTO transport_caisse(voyage_id,type,montant,motif,date_heure,user_id) VALUES(?,'encaissement',?,?,NOW(),?)",[$id,round($e['fret']-$e['avance'],2),mb_substr("Fret encaissé (Autre) — étape ".$e['ordre'].($e['avance']>0?' (solde après avance)':''),0,190),$uid]);
          Database::run("INSERT INTO transport_paiements(etape_id,date,montant,mode,user_id) VALUES(?,CURDATE(),?,'especes',?)",[$e['id'],$e['fret'],$uid]);
          Database::run('UPDATE transport_etapes SET fret_paye=fret WHERE id=?',[$e['id']]);
        } else {
          $tid=Gestion::run("INSERT INTO transactions(type,date,tiers_id,montant,paye,echeance,libelle) VALUES('vente',?,?,?,?,?,?)",[$v['date'],$e['societe_id'],$e['fret'],$e['avance'],$e['echeance']?:null,$txt]);
          // avance déjà reçue par le convoyeur (déjà dans sa caisse de déplacement) : correction de solde SANS mouvement de caisse, pour ne pas compter l'argent deux fois
          if($e['avance']>0) Gestion::run("INSERT INTO versements(tiers_id,date,type,montant,motif,user_id) VALUES(?,CURDATE(),'correction',?,?,?)",[$e['societe_id'],$e['avance'],mb_substr('Avance transport reçue par le convoyeur (opération '.$tid.')',0,200),$uid]);
          Database::run('UPDATE transport_etapes SET transaction_id=? WHERE id=?',[$tid,$e['id']]);
        } }
      Database::run("UPDATE transport_voyages SET statut='valide',valide_par=?,valide_le=NOW() WHERE id=?",[$uid,$id]); }); }
  // ---- retour de la caisse de déplacement vers la caisse de gestion (espèces)
  static function soldeConvoyeur($cv){ return (float)Database::val("SELECT COALESCE(SUM(CASE WHEN k.type IN ('depense','retour') THEN -k.montant ELSE k.montant END),0) FROM transport_caisse k JOIN transport_voyages w ON w.id=k.voyage_id WHERE w.convoyeur_id=?",[$cv]); }
  static function soldesConvoyeurs(){ $m=[];
    foreach(Database::all("SELECT w.convoyeur_id cv,COALESCE(SUM(CASE WHEN k.type IN ('depense','retour') THEN -k.montant ELSE k.montant END),0) solde FROM transport_caisse k JOIN transport_voyages w ON w.id=k.voyage_id GROUP BY w.convoyeur_id") as $r) $m[$r['cv']]=(float)$r['solde'];
    $ids=array_unique(array_merge(array_keys($m),array_column(self::convoyeurs(),'id'))); $n=self::userNames($ids); $out=[];
    foreach($ids as $id) $out[]=['id'=>$id,'nom'=>$n[$id]??'?','solde'=>$m[$id]??0];
    usort($out,function($a,$b){ return strcmp($a['nom'],$b['nom']); }); return $out; }
  static function mouvements($cv=null){ $w=$cv?' WHERE w.convoyeur_id='.(int)$cv:'';
    $r=Database::all("SELECT k.*,w.date vdate,w.id vid,w.convoyeur_id cv FROM transport_caisse k JOIN transport_voyages w ON w.id=k.voyage_id$w ORDER BY k.date_heure DESC,k.id DESC LIMIT 60");
    $n=self::userNames(array_column($r,'cv')); $out=[];
    foreach($r as $x){ $x['voyage']=self::numero(['id'=>$x['vid'],'date'=>$x['vdate']]); $x['convoyeur']=$n[$x['cv']]??'?'; $out[]=$x; } return $out; }
  // Caisse de déplacement : voyages d'un convoyeur (du plus récent au plus ancien) et mouvements d'un seul voyage
  static function voyagesDe($cv){ $r=Database::all('SELECT id,date,statut FROM transport_voyages WHERE convoyeur_id=? ORDER BY id DESC',[(int)$cv]); foreach($r as &$v) $v['numero']=self::numero($v); return $r; }
  static function caisseVoyage($vid,$cv){ $v=Database::one('SELECT * FROM transport_voyages WHERE id=? AND convoyeur_id=?',[(int)$vid,(int)$cv]); if(!$v) return null;
    $v['numero']=self::numero($v); $v['lignes']=Database::all('SELECT * FROM transport_caisse WHERE voyage_id=? ORDER BY date_heure,id',[$v['id']]);
    $n=self::userNames(array_column($v['lignes'],'user_id')); foreach($v['lignes'] as &$l) $l['auteur']=$n[$l['user_id']]??'?'; unset($l);
    $s=self::sums($v['id']); $v['report']=self::report($cv,$v['id']); $v['remis']=(float)$s['remis']; $v['encaisse']=(float)$s['encaisse']; $v['depense']=(float)$s['depense']; $v['retour']=(float)$s['retour'];
    $v['solde']=$v['report']+$v['remis']+$v['encaisse']-$v['depense']-$v['retour']; return $v; }
  static function retour($cv,$m,$uid){ $m=round($m,2); if($m<=0) throw new Exception('Montant invalide');
    if(!Gestion::val("SELECT id FROM users WHERE id=? AND role='convoyeur'",[$cv])) throw new Exception('Convoyeur introuvable');
    Tx::both(function() use($cv,$m,$uid){
      $a=Database::val('SELECT id FROM transport_voyages WHERE convoyeur_id=? ORDER BY id DESC LIMIT 1 FOR UPDATE',[$cv]); if(!$a) throw new Exception('Aucun voyage : rien à retourner');
      $s=self::soldeConvoyeur($cv); if($m>$s+0.001) throw new Exception('Montant supérieur au solde disponible : '.nb($s));
      Database::run("INSERT INTO transport_caisse(voyage_id,type,montant,motif,date_heure,user_id) VALUES(?,'retour',?,'Retour à la caisse de gestion',NOW(),?)",[$a,$m,$uid]);
      $n=self::userNames([$cv]); Caisse::move('entree',$m,'Retour caisse de déplacement — '.($n[$cv]??'convoyeur'),$uid); }); }
  static function supprimer($id,$uid){
    Tx::both(function() use($id,$uid){ $v=self::open($id); $lib=self::numero($v);
      if(Database::val("SELECT COUNT(*) FROM transport_caisse WHERE voyage_id=? AND type IN ('depense','retour')",[$id])) throw new Exception('Suppression impossible : des dépenses ou un retour d\'argent ont été saisis. Validez le voyage à la place.');
      if((float)Database::val('SELECT COALESCE(SUM(avance),0) FROM transport_etapes WHERE voyage_id=?',[$id])>0.001) throw new Exception('Suppression impossible : une avance client a été encaissée par le convoyeur. Mettez les avances à 0 ou validez le voyage.');
      Prime::purgerVoyage($id);
      $remis=(float)Database::val("SELECT COALESCE(SUM(montant),0) FROM transport_caisse WHERE voyage_id=? AND type='remise'",[$id]);
      if($remis>0.001) Caisse::move('entree',$remis,"Brouillon $lib supprimé : remise rendue",$uid);
      Database::run('DELETE FROM transport_caisse WHERE voyage_id=?',[$id]); Database::run('DELETE FROM transport_etapes WHERE voyage_id=?',[$id]); Database::run('DELETE FROM transport_voyages WHERE id=?',[$id]); }); }
  static function bilan($id,$u){ $v=self::find($id,$u); if(!$v) return null; $fret=$paye=$budget=0;
    foreach($v['etapes'] as $e){ $fret+=$e['fret']; $paye+=$e['fret_paye']; $budget+=$e['deplacement']+$e['gasoil']+$e['docker']; }
    return $v+['fret'=>$fret,'fret_paye'=>$paye,'fret_du'=>$fret-$paye,'budget'=>$budget,'resultat'=>$fret-$v['depense']+Prime::remboursesVoyage($id)]; }
}
