<h2>Voyages</h2><?php if($err): ?><div class="err"><?=h($err)?></div><?php endif; ?>
<?php if($adm): ?><form method="post" class="card"><b>Nouveau voyage</b> <input type="date" name="date" value="<?=date('Y-m-d')?>" required>
<select name="camion_id" required><option value="">— Camion —</option><?php foreach($camions as $c): ?><option value="<?=$c['id']?>"><?=h($c['immatriculation'])?></option><?php endforeach; ?></select>
<select name="convoyeur_id" required><option value="">— Convoyeur —</option><?php foreach($convoyeurs as $c): ?><option value="<?=$c['id']?>"><?=h($c['nom'])?></option><?php endforeach; ?></select><button>Créer</button>
<br><small>Les convoyeurs se créent dans l'application de gestion (Utilisateurs, rôle Convoyeur).</small></form><?php endif; ?>
<div class="card w"><table><tr><th>N°</th><th>Date</th><th>Camion</th><th>Convoyeur</th><th>Étapes</th><th>Caisse déplacement</th><th>Statut</th><th></th></tr>
<?php foreach($rows as $r): ?><tr><td><?=h($r['numero'])?></td><td><?=h($r['date'])?></td><td><?=h($r['immatriculation'])?></td><td><?=h($r['convoyeur'])?></td><td><?=$r['n']?></td><td><?=nb($r['solde'])?></td><td><?=$r['statut']==='brouillon'?'Brouillon':'Validé'?></td>
<td><a href="<?=h(u('voyage/voir',['id'=>$r['id']]))?>">Ouvrir</a><?php if($adm): ?> · <a href="<?=h(u('voyage/bilan',['id'=>$r['id']]))?>">Bilan</a><?php if($r['statut']==='brouillon'): ?> <form method="post" style="display:inline" onsubmit="return confirm('Supprimer ce brouillon ?')"><button name="supprimer" value="<?=$r['id']?>" style="background:#c0392b">Supprimer</button></form><?php endif; ?><?php endif; ?></td></tr><?php endforeach; ?></table>
<?php if(!$rows): ?><p>Aucun voyage.</p><?php endif; ?></div>
