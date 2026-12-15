<?php $T=['remise'=>'Remise','depense'=>'Dépense','encaissement'=>'Fret / avance encaissé','retour'=>'Retour à la caisse','report'=>'Report','transfert'=>'Transfert'];
$nomcv=''; foreach($cvs as $c) if($c['id']==$cv) $nomcv=$c['nom']; ?>
<h2><?=$adm?'Caisses de déplacement':'Ma caisse de déplacement'?></h2><?php if($err): ?><div class="err"><?=h($err)?></div><?php endif; ?>
<?php if($adm): ?><p><?php foreach($cvs as $c): ?><a href="<?=h(u('caisse/index',['cv'=>$c['id']]))?>" class="card" style="display:inline-block;padding:10px 16px;margin:0 6px 8px 0;text-decoration:none;font-weight:600;<?=$c['id']==$cv?'background:#2f7d4f;color:#fff':''?>"><?=h($c['nom'])?><br><small><?=nb($c['solde'])?></small></a><?php endforeach; ?></p>
<?php if(!$cvs): ?><div class="card">Aucun convoyeur.</div><?php endif; ?><?php endif; ?>
<?php if($cv): ?><div class="card"><p><?=$adm?'Convoyeur : <b>'.h($nomcv).'</b> · ':''?>Solde disponible : <b><?=nb($solde)?></b></p>
<?php if($solde>0.001): ?><form method="post" onsubmit="return confirm('Enregistrer ce retour dans la caisse de gestion ?')"><?php if($adm): ?><input type="hidden" name="convoyeur_id" value="<?=$cv?>"><?php endif; ?><input type="number" step="0.01" min="0.01" max="<?=number_format($solde,2,'.','')?>" name="montant" value="<?=number_format($solde,2,'.','')?>" required><button>Retourner à la caisse de gestion (espèces)</button></form>
<small>Le montant est enregistré tout de suite comme entrée dans la caisse espèces de la gestion. Remettez l'argent à l'administrateur.</small><?php else: ?><p>Rien à retourner.</p><?php endif; ?></div>
<?php if($vo): $np=count($vs); ?>
<div class="card" style="display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:8px">
<span><?php if($pos+1<$np): ?><a href="<?=h(u('caisse/index',['cv'=>$cv,'vo'=>$vs[$pos+1]['id']]))?>">&larr; Voyage précédent</a><?php else: ?><span style="opacity:.4">&larr; Voyage précédent</span><?php endif; ?></span>
<b><?=h($vo['numero'])?> · <?=h($vo['date'])?> · <?=$vo['statut']==='brouillon'?'brouillon':'validé'?> <small>(<?=$pos+1?> / <?=$np?>)</small></b>
<span><?php if($pos>0): ?><a href="<?=h(u('caisse/index',['cv'=>$cv,'vo'=>$vs[$pos-1]['id']]))?>">Voyage suivant &rarr;</a><?php else: ?><span style="opacity:.4">Voyage suivant &rarr;</span><?php endif; ?></span></div>
<div class="card w"><p>Report : <b><?=nb($vo['report'])?></b> · Remis : <b><?=nb($vo['remis'])?></b> · Encaissé : <b><?=nb($vo['encaisse'])?></b> · Dépensé : <b><?=nb($vo['depense'])?></b> · Retourné : <b><?=nb($vo['retour'])?></b> · Solde à la fin de ce voyage : <b><?=nb($vo['solde'])?></b></p>
<table><tr><th>Date et heure</th><th>Type</th><th>Motif</th><th>Somme</th><th>Par</th></tr>
<?php foreach($vo['lignes'] as $l): ?><tr><td><?=h($l['date_heure'])?></td><td><?=h($T[$l['type']]??$l['type'])?></td><td><?=h($l['motif'])?></td><td class="<?=in_array($l['type'],['depense','retour'])?'late':''?>"><?=nb($l['montant'])?></td><td><?=h($l['auteur'])?></td></tr><?php endforeach; ?></table>
<?php if(!$vo['lignes']): ?><p>Aucun mouvement pour ce voyage.</p><?php endif; ?></div>
<?php else: ?><div class="card">Aucun voyage pour ce convoyeur.</div><?php endif; ?><?php endif; ?>
