<?php /* Ticket du voyage pour imprimante thermique (papier 50 mm, zone imprimable ~48 mm). Page autonome, sans menu. */
$dev=cfg('devise','')?:'Ar'; $n0=function($x){ return number_format((float)$x,0,',',' '); }; ?>
<!DOCTYPE html><html lang="fr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Ticket <?=h($v['numero'])?></title><style>
@page{size:50mm auto;margin:0}
html,body{margin:0;background:#fff}
body{font:12px/1.35 "Courier New",Courier,monospace;color:#000}
.t{width:48mm;margin:0 auto;padding:2mm 1mm 6mm;box-sizing:border-box}
.c{text-align:center}.big{font-size:15px;font-weight:700}.r{display:flex;justify-content:space-between;gap:4px}
hr{border:0;border-top:1px dashed #000;margin:5px 0}b{font-weight:700}
.bar{padding:8px;text-align:center;font:14px system-ui,sans-serif;background:#eef}.bar a,.bar button{font:inherit;margin:0 4px;padding:8px 14px}
@media print{.bar{display:none}.t{width:auto}}
</style></head><body>
<div class="bar"><button onclick="window.print()">Imprimer le ticket</button><a href="<?=h(u('voyage/voir',['id'=>$v['id']]))?>">Retour</a></div>
<div class="t">
<div class="c big"><?=h(mb_substr(cfg('entreprise','Rizerie'),0,24))?></div><div class="c">Ticket de voyage<?=$v['statut']==='brouillon'?' (provisoire)':''?></div><hr>
<div class="r"><span>N°</span><b><?=h($v['numero'])?></b></div>
<div class="r"><span>Date</span><span><?=h(date('d/m/Y',strtotime($v['date'])))?></span></div>
<div>Camion : <?=h($v['immatriculation'])?></div><div>Convoyeur : <?=h($v['convoyeur'])?></div><hr>
<b>Étapes</b>
<?php foreach($v['etapes'] as $e): if((float)$e['fret']<=0&&!$e['lieu_chargement']&&!$e['lieu_dechargement']&&!$e['societe_id']) continue; $trajet=trim(($e['lieu_chargement']?:'?').' > '.($e['lieu_dechargement']?:'?')); ?>
<div><?=h($e['occasionnel']?'Autre (cash)':($e['societe']?:'—'))?></div><div style="font-size:11px"><?=h($trajet)?></div>
<div class="r"><span><?=$e['tonnage_kg']!==null&&(float)$e['tonnage_kg']>0?h($n0($e['tonnage_kg'])).' kg':''?></span><span><?=$n0($e['fret'])?></span></div>
<?php endforeach; ?><hr>
<div class="r"><span>Fret total</span><b><?=$n0($v['fret'])?></b></div>
<div class="r"><span>Argent remis</span><span><?=$n0($v['remis'])?></span></div>
<?php if($v['encaisse']>0): ?><div class="r"><span>Encaissé</span><span><?=$n0($v['encaisse'])?></span></div><?php endif; ?>
<div class="r"><span>Dépenses</span><span>-<?=$n0($v['depense'])?></span></div><hr>
<?php $eqv=array_values(array_filter(Prime::visibles($v['equipe'],Auth::user()),function($q){ return !$q['annulee']; })); if($eqv): ?><b>Primes de voyage</b>
<?php foreach($eqv as $q): ?><div><?=h(mb_substr($q['nom'],0,18))?> (<?=h($q['fonction_lib'])?>)</div><div class="r"><span>Prime</span><b><?=$n0($q['prime_finale'])?></b></div><div class="r"><span>Payé</span><span><?=$n0($q['net'])?></span></div><div class="r"><span>Reste</span><span><?=$n0($q['reste'])?></span></div>
<?php endforeach; ?><hr><?php endif; ?>
<div class="r big"><span>Solde caisse</span><span><?=$n0($v['solde'])?></span></div>
<div class="c" style="font-size:11px">montants en <?=h($dev)?></div><hr>
<?php if($v['statut']==='valide'): ?><div class="c">Validé</div><?php endif; ?>
<div class="c"><?=h(date('d/m/Y H:i'))?></div><div class="c">Merci</div><div class="c">. . . . . . . . . .</div>
</div></body></html>
