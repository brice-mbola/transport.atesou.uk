<?php
class Caisse {   // caisse espèces / virtuelle partagée avec l application de gestion
  static function solde($compte='especes'){ $e=$compte==='especes'; $c=$e?"mode='especes'":"mode<>'especes'"; $p=$e?"p.mode='especes'":"p.mode<>'especes'";
    return (float)Gestion::val("SELECT (SELECT COALESCE(SUM(IF(type='entree',montant,-montant)),0) FROM caisse WHERE $c)+(SELECT COALESCE(SUM(IF(t.type='vente',p.montant,-p.montant)),0) FROM paiements p JOIN transactions t ON t.id=p.transaction_id WHERE $p)"); }
  static function move($sens,$m,$motif,$uid,$mode='especes'){
    Gestion::run('INSERT INTO caisse(date,type,montant,motif,user_id,mode) VALUES(CURDATE(),?,?,?,?,?)',[$sens,round($m,2),mb_substr($motif,0,190),$uid,$mode]); }
}
