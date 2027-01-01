<h2>Mon solde — primes de voyage</h2>
<?php if(!$emp): ?><div class="card">Votre compte n'est pas encore lié à une fiche employé. Demandez à l'administrateur de le faire (Gestion, page Utilisateurs).</div>
<?php else: ?>
<div class="g"><div class="card k">Primes prévues<b><?=nb($tot['prevu'])?></b></div><div class="card k">Déjà reçu<b><?=nb($tot['paye'])?></b></div><div class="card k">Reste à recevoir<b><?=nb($tot['reste'])?></b></div></div>
<?php if(!$rows): ?><div class="card">Aucune prime de voyage pour le moment.</div><?php else: ?>
<div class="card w"><table><tr><th>Voyage</th><th>Date</th><th>Fonction</th><th>Prime</th><th>Reçu</th><th>Reste</th><th>Statut</th></tr>
<?php foreach($rows as $q): ?><tr><td><?=h($q['voyage'])?></td><td><?=h($q['date'])?></td><td><?=h($q['fonction_lib'])?></td><td><?=nb($q['prime_finale'])?></td><td><?=nb($q['net'])?></td><td><?=nb($q['reste'])?></td><td><?=h(Prime::statuts()[$q['statut']])?></td></tr>
<?php foreach($q['paiements'] as $p): ?><tr style="font-size:.9em;color:#555"><td colspan="7">&nbsp;&nbsp;↳ <?=$p['sens']==='paiement'?'Versement':'Remboursement'?> <?=nb($p['montant'])?> le <?=h($p['date_paiement'])?></td></tr><?php endforeach; ?>
<?php endforeach; ?></table></div><?php endif; ?>
<p><small>Les primes de voyage sont distinctes de votre salaire mensuel.</small></p><?php endif; ?>
