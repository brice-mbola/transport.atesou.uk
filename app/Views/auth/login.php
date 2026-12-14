<div class="card" style="max-width:380px;margin:40px auto"><h2><?=$vide?'Créer le compte administrateur':'Connexion'?></h2>
<?php if($err): ?><div class="err"><?=h($err)?></div><?php endif; ?>
<form method="post"><p><input name="login" placeholder="Identifiant" required autofocus style="width:95%"></p>
<p><input type="password" name="mdp" placeholder="Mot de passe" required style="width:95%"></p><button><?=$vide?'Créer et se connecter':'Se connecter'?></button></form></div>
