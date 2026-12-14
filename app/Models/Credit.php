<?php
class Credit {   // le fret à crédit est une vente dans la base gestion : il apparait dans le solde du client
  static function due(){
    $r=Database::all("SELECT e.*,v.date,v.id vid FROM transport_etapes e JOIN transport_voyages v ON v.id=e.voyage_id AND v.statut='valide' WHERE e.transaction_id IS NOT NULL ORDER BY v.date,e.ordre");
    if(!$r) return [];
    $ids=array_column($r,'transaction_id'); $g=[];
    foreach(Gestion::all('SELECT t.id,t.montant,t.paye,t.statut,t.echeance,x.nom FROM transactions t JOIN tiers x ON x.id=t.tiers_id WHERE t.id IN ('.implode(',',array_fill(0,count($ids),'?')).')',$ids) as $x) $g[$x['id']]=$x;
    $out=[]; foreach($r as $e){ $x=$g[$e['transaction_id']]??null; if(!$x||$x['statut']!=='valide'||$x['montant']-$x['paye']<=0.001) continue;
      $e['fret']=$x['montant']; $e['fret_paye']=$x['paye']; $e['echeance']=$x['echeance']; $e['societe']=$x['nom']; $out[]=$e; }
    usort($out,function($a,$b){ return strcmp($a['societe'].$a['date'],$b['societe'].$b['date']); }); return $out; }
  static function pay($eid,$m,$mode,$ref,$uid){ $m=round($m,2);
    Tx::both(function() use($eid,$m,$mode,$ref,$uid){
      $e=Database::one("SELECT e.* FROM transport_etapes e JOIN transport_voyages v ON v.id=e.voyage_id AND v.statut='valide' WHERE e.id=? AND e.transaction_id IS NOT NULL FOR UPDATE",[$eid]);
      if(!$e) throw new Exception('Étape introuvable ou voyage non validé');
      $t=Gestion::one('SELECT montant,paye,statut FROM transactions WHERE id=? FOR UPDATE',[$e['transaction_id']]);
      if(!$t||$t['statut']!=='valide') throw new Exception('Facture annulée ou introuvable');
      if($m<=0||$m>$t['montant']-$t['paye']+0.001) throw new Exception('Paiement invalide');
      $mode=mode_ok($mode);
      Gestion::run('INSERT INTO paiements(transaction_id,date,montant,mode,reference) VALUES(?,CURDATE(),?,?,?)',[$e['transaction_id'],$m,$mode,$ref?:null]);
      Gestion::run('UPDATE transactions SET paye=paye+? WHERE id=?',[$m,$e['transaction_id']]);
      Database::run('INSERT INTO transport_paiements(etape_id,date,montant,mode,reference,user_id) VALUES(?,CURDATE(),?,?,?,?)',[$eid,$m,$mode,$ref?:null,$uid]); }); }
}
