<?php
// Messages envoyés au convoyeur (e-mail personnel de sa fiche utilisateur). Un échec d'envoi ne bloque JAMAIS l'opération :
// le résultat est un avertissement affiché à l'écran et une ligne dans transport_mails.
class Notify {
  private static function personne($id){ try{ return Gestion::one('SELECT id,nom,email FROM users WHERE id=?',[(int)$id])?:null; }catch(Throwable $e){ return null; } }
  private static function journal($vid,$type,$dest,$statut,$err=''){ try{ Database::run('INSERT INTO transport_mails(voyage_id,type,destinataire,statut,erreur) VALUES(?,?,?,?,?)',[$vid,$type,mb_substr((string)$dest,0,160),$statut,mb_substr((string)$err,0,200)]); }catch(Throwable $e){ error_log('transport_mails : '.$e->getMessage()); } }
  /** @return array|null  [niveau 'ok'|'warn', message] ou null si l'envoi n'est pas configuré */
  private static function envoyer($vid,$type,$cv,$sujet,$texte,$auteurId,$pj=[]){
    if(!Mailer::enabled()) return null;
    $c=self::personne($cv); $nom=$c['nom']??'le convoyeur';
    if(!$c||!Mailer::valid((string)$c['email'])){ self::journal($vid,$type,'', 'sans_adresse'); return ['warn',"Aucun e-mail valide pour $nom : message non envoyé (ajoutez-le dans Utilisateurs)."]; }
    $a=self::personne($auteurId); $opt=['attachments'=>$pj]; if($a&&Mailer::valid((string)$a['email'])){ $opt['replyTo']=$a['email']; $opt['replyName']=$a['nom']; }
    if($a) $opt['fromName']=$a['nom'].' — '.cfg('entreprise','Rizerie');
    try{ Mailer::send($c['email'],$sujet,$texte,$opt); self::journal($vid,$type,$c['email'],'envoye'); return ['ok','E-mail envoyé à '.$nom.' ('.$c['email'].').']; }
    catch(Throwable $e){ error_log('Mail voyage '.$vid.' : '.$e->getMessage()); self::journal($vid,$type,$c['email'],'echec',$e->getMessage()); return ['warn','E-mail non envoyé à '.$nom.' : '.$e->getMessage()]; } }
  static function valide($id,$uid){ try{
      $v=Voyage::bilan((int)$id,['role'=>'admin','id'=>$uid]); if(!$v||$v['statut']!=='valide') return null;
      $a=self::personne($uid); $dev=cfg('devise','Ar')?:'Ar'; $d=date('d/m/Y',strtotime($v['date']));
      $t="Bonjour {$v['convoyeur']},\n\nLe voyage {$v['numero']} du $d (camion {$v['immatriculation']}) a été validé".($a?" par {$a['nom']}":'').".\nLe détail est dans le PDF joint.\n\n"
        .'Argent remis : '.nb($v['remis']).' '.$dev."\nSolde de votre caisse de déplacement : ".nb($v['solde']).' '.$dev.self::textePrime($v,$dev)."\n\nCordialement,\n".cfg('entreprise','Rizerie');
      return self::envoyer($v['id'],'validation',$v['convoyeur_id'],'Voyage '.$v['numero'].' validé',$t,$uid,[['nom'=>'Voyage-'.$v['numero'].'.pdf','type'=>'application/pdf','data'=>self::pdf($v)]]);
    }catch(Throwable $e){ error_log('Notify::valide '.$e->getMessage()); return ['warn','E-mail non préparé : '.$e->getMessage()]; } }
  static function remise($id,$montant,$uid){ try{
      $v=Voyage::bilan((int)$id,['role'=>'admin','id'=>$uid]); if(!$v) return null; $a=self::personne($uid); $dev=cfg('devise','Ar')?:'Ar'; $d=date('d/m/Y',strtotime($v['date']));
      $t="Bonjour {$v['convoyeur']},\n\n".($a?$a['nom']:'L\'administration')." vous a remis ".nb($montant)." $dev pour le voyage {$v['numero']} du $d (camion {$v['immatriculation']}).\n\n"
        .'Solde de votre caisse de déplacement : '.nb($v['solde'])." $dev\n\nCordialement,\n".cfg('entreprise','Rizerie');
      return self::envoyer($v['id'],'remise',$v['convoyeur_id'],'Remise d\'argent — voyage '.$v['numero'],$t,$uid);
    }catch(Throwable $e){ error_log('Notify::remise '.$e->getMessage()); return ['warn','E-mail non préparé : '.$e->getMessage()]; } }
  private static function textePrime($v,$dev){ $l=''; foreach(Prime::visibles($v['equipe']??[],['role'=>'convoyeur','id'=>$v['convoyeur_id']]) as $q){ if($q['annulee']) continue;
      $l.="\nVotre prime de voyage ({$q['fonction_lib']}) : ".nb($q['prime_finale']).' '.$dev.' — payé : '.nb($q['net']).', reste : '.nb($q['reste']); } return $l; }
  // ---- PDF du bilan d'un voyage (A4)
  static function pdf($v){ $p=new SimplePdf(); $L=40; $R=555; $y=50; $dev=cfg('devise','Ar')?:'Ar';
    $p->text($L,$y,cfg('entreprise','Rizerie'),15,2); $y+=18; if(cfg('adresse')||cfg('telephone')){ $p->text($L,$y,trim(cfg('adresse').'  '.cfg('telephone')),9); $y+=12; }
    $y+=8; $p->text($L,$y,'Bilan du voyage '.$v['numero'].($v['statut']==='valide'?'  (validé)':'  (provisoire)'),13,2); $y+=18;
    $p->text($L,$y,'Date : '.date('d/m/Y',strtotime($v['date'])).'    Camion : '.$v['immatriculation'].'    Convoyeur : '.$v['convoyeur'],10); $y+=22;
    $k=[['Fret total',$v['fret']],['Dépenses réelles',$v['depense']],['Résultat',$v['resultat']],['Fret à encaisser',$v['fret_du']]]; $w=($R-$L)/4;
    foreach($k as $i=>$c){ $x=$L+$i*$w; $p->rect($x,$y,$w-6,40); $p->text($x+6,$y+14,$c[0],8.5); $p->right($x+$w-12,$y+32,nb($c[1]),11,true); } $y+=58;
    $p->text($L,$y,'Déplacements',11,2); $y+=6; $p->line($L,$y,$R,$y); $y+=13;
    $cols=[['Chargement -> Déchargement',$L],['Société',$L+190]]; foreach($cols as $c) $p->text($c[1],$y,$c[0],8.5,2);
    foreach([['Fret',$R-70],['Encaissé',$R]] as $c) $p->right($c[1],$y,$c[0],8.5,true); $y+=4; $p->line($L,$y,$R,$y); $y+=12;
    foreach($v['etapes'] as $i=>$e){ if((float)$e['fret']<=0&&!$e['lieu_chargement']&&!$e['lieu_dechargement']&&!$e['societe_id']) continue; if($y>780){ $p->page(); $y=50; }
      $tr=trim(($e['lieu_chargement']?:'?').' -> '.($e['lieu_dechargement']?:'?')); $p->text($L,$y,($i+1).'. '.mb_substr($tr,0,38),9);
      $p->text($L+190,$y,mb_substr($e['occasionnel']?'Autre (cash)':(string)$e['societe'],0,26),9);
      $p->right($R-70,$y,nb($e['fret']),9); $p->right($R,$y,nb($e['fret_paye']),9); $y+=13;
      if($e['tonnage_kg']!==null&&(float)$e['tonnage_kg']>0){ $p->text($L+12,$y,nb($e['tonnage_kg']).' kg x '.nb($e['tarif_kg']).' / kg',8,1); $y+=11; } }
    $p->line($L,$y,$R,$y); $y+=14; $p->text($L,$y,'Total fret',9.5,2); $p->right($R-70,$y,nb($v['fret']),9.5,true); $p->right($R,$y,nb($v['fret_paye']),9.5,true); $y+=26;
    if($y>700){ $p->page(); $y=50; }
    $p->text($L,$y,'Caisse de déplacement du convoyeur',11,2); $y+=6; $p->line($L,$y,$R,$y); $y+=13;
    foreach([['Report des voyages précédents',$v['report']],['Argent remis',$v['remis']],['Fret encaissé / avances',$v['encaisse']],['Dépenses',-$v['depense']],['Retours à la caisse de gestion',-$v['retour']]] as $r){ $p->text($L,$y,$r[0],9.5); $p->right($R,$y,nb($r[1]),9.5); $y+=13; }
    $p->line($L,$y,$R,$y); $y+=14; $p->text($L,$y,'Solde de la caisse (reporté au voyage suivant)',10,2); $p->right($R,$y,nb($v['solde']),10.5,true); $y+=24;
    $eqv=array_values(array_filter(Prime::visibles($v['equipe']??[],['role'=>'convoyeur','id'=>$v['convoyeur_id']]),function($q){ return !$q['annulee']; }));
    if($eqv){ if($y>740){ $p->page(); $y=50; } $p->text($L,$y,'Primes de voyage',11,2); $y+=6; $p->line($L,$y,$R,$y); $y+=13;
      foreach($eqv as $q){ $p->text($L,$y,mb_substr($q['nom'].' ('.$q['fonction_lib'].')',0,34),9.5); $p->right($R-215,$y,'Prime '.nb($q['prime_finale']),9.5); $p->right($R-105,$y,'Payé '.nb($q['net']),9.5); $p->right($R,$y,'Reste '.nb($q['reste']),9.5); $y+=13; } $y+=12; }
    $T=['remise'=>'Remise','depense'=>'Dépense','encaissement'=>'Encaissé','retour'=>'Retour','report'=>'Report'];
    if($v['lignes']){ $p->text($L,$y,'Mouvements',11,2); $y+=6; $p->line($L,$y,$R,$y); $y+=13;
      foreach($v['lignes'] as $l){ if($y>800){ $p->page(); $y=50; }
        $p->text($L,$y,substr($l['date_heure'],0,16),8.5); $p->text($L+92,$y,$T[$l['type']]??$l['type'],8.5); $p->text($L+150,$y,mb_substr((string)$l['motif'],0,60),8.5); $p->right($R,$y,nb($l['montant']),8.5); $y+=12; } }
    $p->text($L,830,'Montants en '.$dev.' - document généré le '.date('d/m/Y H:i'),7.5);
    return $p->output(); }
}
