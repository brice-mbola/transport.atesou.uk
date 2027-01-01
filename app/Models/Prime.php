<?php
// Primes de voyage de l'équipe (chauffeur, convoyeur / aide chauffeur). Distinctes du salaire mensuel (base employes).
// Règle de référence : REGLE_REFERENCE_PRIMES_VOYAGE_TRANSPORT_ATESOU.md
class Prime {
  static function fonctions(){ return ['chauffeur'=>'Chauffeur','convoyeur'=>'Convoyeur','aide_chauffeur'=>'Aide chauffeur']; }
  static function statuts(){ return ['prevue'=>'Prévue','partielle'=>'Partiellement payée','payee'=>'Payée','annulee'=>'Annulée']; }
  private static function montant($v,$nom){ if(!is_numeric(str_replace(',','.',(string)$v))) throw new Exception("$nom : montant invalide"); return round((float)str_replace(',','.',(string)$v),2); }
  static function log($eq,$vid,$action,$detail,$uid){ Database::run('INSERT INTO transport_prime_journal(equipe_id,voyage_id,action,detail,user_id) VALUES(?,?,?,?,?)',[$eq,$vid,$action,mb_substr((string)$detail,0,300),$uid]); }
  // ---- barème (paramètres Transport)
  static function bareme(){ $m=array_fill_keys(array_keys(self::fonctions()),0.0);
    foreach(Database::all('SELECT fonction,montant FROM transport_primes_bareme') as $r) $m[$r['fonction']]=(float)$r['montant']; return $m; }
  static function baremeInfos(){ return Database::all('SELECT * FROM transport_primes_bareme'); }
  static function saveBareme($p,$uid){ $vals=[];
    foreach(self::fonctions() as $k=>$l){ $v=self::montant($p['b'][$k]??'',$l); if($v<0) throw new Exception("$l : le tarif ne peut pas être négatif"); if($v>999999999) throw new Exception("$l : tarif trop élevé"); $vals[$k]=$v; }
    Database::tx(function() use($vals,$uid){ $old=self::bareme();
      foreach($vals as $k=>$v){ if(abs($old[$k]-$v)<0.001) continue;
        Database::run('UPDATE transport_primes_bareme SET montant=?,maj_le=NOW(),maj_par=? WHERE fonction=?',[$v,$uid,$k]);
        self::log(null,null,'bareme',"$k : ".nb($old[$k]).' -> '.nb($v).' (s\'applique aux nouvelles affectations seulement)',$uid); } }); }
  // ---- employés (base employes, lecture seule : droit SELECT donné à transportuser par install.sh)
  static function employes(){ try{ return Database::all('SELECT id,nom,poste FROM employes.employes WHERE actif=1 ORDER BY nom'); }
    catch(Throwable $e){ error_log('Prime::employes '.$e->getMessage()); throw new Exception('La liste des employés est inaccessible : relancez install.sh --upgrade (droit de lecture sur la base employés).'); } }
  static function employeNoms($ids){ $ids=array_values(array_unique(array_map('intval',$ids))); if(!$ids) return [];
    try{ $m=[]; foreach(Database::all('SELECT id,nom FROM employes.employes WHERE id IN ('.implode(',',array_fill(0,count($ids),'?')).')',$ids) as $r) $m[$r['id']]=$r['nom']; return $m; }catch(Throwable $e){ return []; } }
  static function employeDe($userId){ try{ $e=Gestion::val('SELECT employe_id FROM users WHERE id=?',[(int)$userId]); return $e?(int)$e:0; }catch(Throwable $e){ return 0; } }
  // ---- calculs
  static function statut($q){ if($q['annulee']) return 'annulee'; $n=(float)$q['paye']-(float)$q['rembourse'];
    if($q['prime_finale']>0.004 && $n>=(float)$q['prime_finale']-0.004) return 'payee'; return $n>0.004?'partielle':'prevue'; }
  private static function enrichir($rows){ if(!$rows) return []; $noms=self::employeNoms(array_column($rows,'employe_id')); $out=[];
    foreach($rows as $q){ $q['paye']=(float)$q['paye']; $q['rembourse']=(float)$q['rembourse']; $q['net']=$q['paye']-$q['rembourse'];
      $q['reste']=$q['annulee']?0.0:max(0,round((float)$q['prime_finale']-$q['net'],2)); $q['statut']=self::statut($q);
      $q['nom']=$noms[$q['employe_id']]??$q['employe_nom']; $q['fonction_lib']=self::fonctions()[$q['fonction']]??$q['fonction']; $out[]=$q; } return $out; }
  private static function base(){ return "SELECT q.*,COALESCE((SELECT SUM(montant) FROM transport_prime_paiements p WHERE p.equipe_id=q.id AND p.sens='paiement'),0) paye,COALESCE((SELECT SUM(montant) FROM transport_prime_paiements p WHERE p.equipe_id=q.id AND p.sens='remboursement'),0) rembourse FROM transport_equipe q"; }
  static function deVoyage($vid){ $r=self::enrichir(Database::all(self::base().' WHERE q.voyage_id=? ORDER BY q.annulee,q.id',[(int)$vid]));
    foreach($r as &$q) $q['paiements']=Database::all('SELECT p.* FROM transport_prime_paiements p WHERE p.equipe_id=? ORDER BY p.id',[$q['id']]); unset($q);
    $uids=[]; foreach($r as $q) foreach($q['paiements'] as $p) $uids[]=$p['user_id']; $n=$uids?Voyage::userNames($uids):[];
    foreach($r as &$q) foreach($q['paiements'] as &$p) $p['auteur']=$n[$p['user_id']]??'?'; unset($q,$p); return $r; }
  static function visibles($equipe,$u){ if(($u['role']??'')==='admin') return $equipe; $e=self::employeDe($u['id']??0); return array_values(array_filter($equipe,function($q) use($e){ return $e&&(int)$q['employe_id']===$e; })); }
  static function totaux($equipe){ $t=['prevu'=>0,'paye'=>0,'reste'=>0]; foreach($equipe as $q){ if($q['annulee']) continue; $t['prevu']+=$q['prime_finale']; $t['paye']+=$q['net']; $t['reste']+=$q['reste']; } return $t; }
  static function remboursesVoyage($vid){ return (float)Database::val("SELECT COALESCE(SUM(p.montant),0) FROM transport_prime_paiements p JOIN transport_equipe q ON q.id=p.equipe_id WHERE q.voyage_id=? AND p.sens='remboursement' AND p.source='voyage'",[(int)$vid]); }
  // ---- équipe du brouillon
  static function ajouter($vid,$emp,$fonction,$ajust,$motif,$uid){ $emp=(int)$emp; $motif=trim((string)$motif); $aj=self::montant($ajust===''||$ajust===null?'0':$ajust,'Ajustement');
    if(!isset(self::fonctions()[$fonction])) throw new Exception('Choisissez la fonction (chauffeur, convoyeur ou aide chauffeur)');
    if($aj!=0 && $motif==='') throw new Exception('Le motif de l\'ajustement est obligatoire');
    Database::tx(function() use($vid,$emp,$fonction,$aj,$motif,$uid){ Voyage::open($vid);
      $nom=self::employeNoms([$emp])[$emp]??null; if(!$nom) throw new Exception('Employé introuvable dans le référentiel Employés');
      if(!Database::val('SELECT COUNT(*) FROM employes.employes WHERE id=? AND actif=1',[$emp])) throw new Exception('Cet employé n\'est pas actif');
      foreach(Database::all('SELECT employe_id,fonction FROM transport_equipe WHERE voyage_id=? AND annulee=0 FOR UPDATE',[$vid]) as $q){
        if((int)$q['employe_id']===$emp) throw new Exception('Cet employé est déjà dans l\'équipe de ce voyage');
        if($fonction==='chauffeur' && $q['fonction']==='chauffeur') throw new Exception('Ce voyage a déjà un chauffeur');
        if($fonction!=='chauffeur' && $q['fonction']!=='chauffeur') throw new Exception('Ce voyage a déjà un convoyeur ou un aide chauffeur'); }
      $base=self::bareme()[$fonction]; $fin=round($base+$aj,2); if($fin<0) throw new Exception('La prime finale ne peut pas être négative : corrigez l\'ajustement');
      $id=Database::run('INSERT INTO transport_equipe(voyage_id,employe_id,employe_nom,fonction,prime_base,ajustement,motif_ajustement,prime_finale,cree_par) VALUES(?,?,?,?,?,?,?,?,?)',[$vid,$emp,$nom,$fonction,$base,$aj,$motif?:null,$fin,$uid]);
      self::log($id,$vid,'creation',"$nom ($fonction) base ".nb($base).' ajustement '.nb($aj).' = '.nb($fin),$uid); }); }
  private static function verrou($id){ $q=Database::one('SELECT * FROM transport_equipe WHERE id=? FOR UPDATE',[(int)$id]); if(!$q) throw new Exception('Prime introuvable'); return $q; }
  private static function netPaye($id){ return (float)Database::val("SELECT COALESCE(SUM(IF(sens='paiement',montant,-montant)),0) FROM transport_prime_paiements WHERE equipe_id=?",[$id]); }
  static function ajuster($id,$ajust,$motif,$uid){ $aj=self::montant($ajust===''||$ajust===null?'0':$ajust,'Ajustement'); $motif=trim((string)$motif);
    if($aj!=0 && $motif==='') throw new Exception('Le motif de l\'ajustement est obligatoire');
    Database::tx(function() use($id,$aj,$motif,$uid){ $q=self::verrou($id); Voyage::open($q['voyage_id']);
      if($q['annulee']) throw new Exception('Prime annulée');
      if(Database::val('SELECT COUNT(*) FROM transport_prime_paiements WHERE equipe_id=?',[$q['id']])) throw new Exception('Ajustement impossible : des paiements existent. Annulez la prime (remboursement) puis recréez-la.');
      $fin=round((float)$q['prime_base']+$aj,2); if($fin<0) throw new Exception('La prime finale ne peut pas être négative : corrigez l\'ajustement');
      Database::run('UPDATE transport_equipe SET ajustement=?,motif_ajustement=?,prime_finale=? WHERE id=?',[$aj,$motif?:null,$fin,$q['id']]);
      self::log($q['id'],$q['voyage_id'],'ajustement','ajustement '.nb($q['ajustement']).' -> '.nb($aj).' ; prime '.nb($q['prime_finale']).' -> '.nb($fin).($motif?" ; $motif":''),$uid); }); }
  // ---- paiements (un versement = une ligne ; sortie réelle de la caisse du voyage)
  static function payer($id,$montant,$source,$date,$ref,$note,$jeton,$uid){ $m=self::montant($montant,'Montant'); $ref=trim((string)$ref); $note=trim((string)$note);
    if($m<=0) throw new Exception('Montant invalide');
    if($source==='gestion') throw new Exception('Le paiement depuis la caisse Gestion sera disponible dans une prochaine version.');
    if($source!=='voyage') throw new Exception('Choisissez la caisse source');
    if(!strtotime((string)$date)) throw new Exception('Date invalide'); $date=date('Y-m-d',strtotime($date));
    if($jeton===''||!preg_match('/^[a-f0-9]{8,40}$/',$jeton)) throw new Exception('Formulaire expiré : rechargez la page');
    try{ Database::tx(function() use($id,$m,$date,$ref,$note,$jeton,$uid){ $q=self::verrou($id);
      if($q['annulee']) throw new Exception('Prime annulée : paiement impossible');
      $reste=round((float)$q['prime_finale']-self::netPaye($q['id']),2);
      if($m>$reste+0.001) throw new Exception('Le paiement ('.nb($m).') dépasse le reste à payer ('.nb($reste).')');
      $v=Database::one('SELECT * FROM transport_voyages WHERE id=?',[$q['voyage_id']]);
      Database::val('SELECT id FROM transport_voyages WHERE convoyeur_id=? ORDER BY id DESC LIMIT 1 FOR UPDATE',[$v['convoyeur_id']]);   // verrou : une seule sortie à la fois sur la caisse de ce convoyeur
      $s=Voyage::soldeConvoyeur($v['convoyeur_id']); if($m>$s+0.001) throw new Exception('Solde insuffisant dans la caisse du voyage : '.nb($s));
      $c=Database::run("INSERT INTO transport_caisse(voyage_id,type,montant,motif,date_heure,user_id) VALUES(?,'depense',?,?,NOW(),?)",[$q['voyage_id'],$m,mb_substr('Prime de voyage — '.$q['employe_nom'].' ('.(self::fonctions()[$q['fonction']]??$q['fonction']).')',0,190),$uid]);
      $pid=Database::run("INSERT INTO transport_prime_paiements(equipe_id,sens,source,montant,date_paiement,caisse_id,reference,note,jeton,user_id) VALUES(?,'paiement','voyage',?,?,?,?,?,?,?)",[$q['id'],$m,$date,$c,$ref?:null,$note?:null,$jeton,$uid]);
      self::log($q['id'],$q['voyage_id'],'paiement',"paiement $pid : ".nb($m).' depuis la caisse du voyage (mouvement '.$c.'), reste '.nb($reste-$m),$uid); });
    }catch(PDOException $e){ if($e->getCode()==23000) throw new Exception('Ce paiement a déjà été enregistré (double envoi ignoré).'); throw $e; } }
  // ---- annulation : les sommes déjà versées sont remboursées (retour dans la caisse source), jamais supprimées
  static function annuler($id,$motif,$uid){ $motif=trim((string)$motif); if($motif==='') throw new Exception('Le motif de l\'annulation est obligatoire');
    Database::tx(function() use($id,$motif,$uid){ $q=self::verrou($id); if($q['annulee']) throw new Exception('Prime déjà annulée');
      $net=self::netPaye($q['id']);
      if($net>0.004){   // remboursement en une ligne, dans la caisse du voyage (seule source de l'étape 1)
        $nv=(float)Database::val("SELECT COALESCE(SUM(IF(sens='paiement',montant,-montant)),0) FROM transport_prime_paiements WHERE equipe_id=? AND source='voyage'",[$q['id']]);
        if(abs($nv-$net)>0.004) throw new Exception('Remboursement impossible automatiquement (paiement depuis une autre caisse).');
        $c=Database::run("INSERT INTO transport_caisse(voyage_id,type,montant,motif,date_heure,user_id) VALUES(?,'encaissement',?,?,NOW(),?)",[$q['voyage_id'],$net,mb_substr('Remboursement prime annulée — '.$q['employe_nom'],0,190),$uid]);
        Database::run("INSERT INTO transport_prime_paiements(equipe_id,sens,source,montant,date_paiement,caisse_id,note,user_id) VALUES(?,'remboursement','voyage',?,CURDATE(),?,?,?)",[$q['id'],$net,$c,mb_substr('Annulation : '.$motif,0,200),$uid]); }
      Database::run('UPDATE transport_equipe SET annulee=1,annulee_le=NOW(),annulee_par=?,annulee_motif=? WHERE id=?',[$uid,mb_substr($motif,0,200),$q['id']]);
      self::log($q['id'],$q['voyage_id'],'annulation',$motif.($net>0.004?' ; remboursé '.nb($net):''),$uid); }); }
  // suppression d'un brouillon : refusée si des paiements existent
  static function purgerVoyage($vid){
    if(Database::val('SELECT COUNT(*) FROM transport_prime_paiements p JOIN transport_equipe q ON q.id=p.equipe_id WHERE q.voyage_id=?',[$vid])) throw new Exception('Suppression impossible : des primes ont déjà été payées. Annulez-les d\'abord (remboursement).');
    Database::run('DELETE FROM transport_equipe WHERE voyage_id=?',[$vid]); }
  // ---- espace personnel « Mon solde »
  static function pourEmploye($emp){ if(!$emp) return [];
    $r=self::enrichir(Database::all(self::base().' WHERE q.employe_id=? ORDER BY q.id DESC',[(int)$emp]));
    if($r){ $vs=[]; foreach(Database::all('SELECT id,date FROM transport_voyages WHERE id IN ('.implode(',',array_fill(0,count($r),'?')).')',array_map('intval',array_column($r,'voyage_id'))) as $v) $vs[$v['id']]=$v;
      foreach($r as &$q){ $v=$vs[$q['voyage_id']]??null; $q['voyage']=$v?Voyage::numero($v):'?'; $q['date']=$v['date']??''; } unset($q); }
    foreach($r as &$q) $q['paiements']=Database::all('SELECT * FROM transport_prime_paiements WHERE equipe_id=? ORDER BY id',[$q['id']]); unset($q); return $r; }
}
