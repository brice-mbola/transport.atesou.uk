<!DOCTYPE html><html lang="fr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title><?=h($title??'Rizerie')?></title><style>
body{font:15px system-ui,sans-serif;margin:0;background:#f6f5f0;color:#222}nav{background:#2f7d4f;padding:10px}nav a{color:#fff;margin-right:16px;text-decoration:none;font-weight:600}
main{max-width:1000px;margin:auto;padding:16px}.card{background:#fff;border:1px solid #ddd;border-radius:10px;padding:14px;margin-bottom:16px}
.g{display:grid;grid-template-columns:repeat(auto-fit,minmax(190px,1fr));gap:10px}.k b{display:block;font-size:1.3em}
table{width:100%;border-collapse:collapse}td,th{padding:6px;border-bottom:1px solid #eee;text-align:left}input,select,button{font:inherit;padding:6px;margin:2px}
button{background:#2f7d4f;color:#fff;border:0;border-radius:6px;cursor:pointer}.late{color:#c0392b;font-weight:600}.err{background:#fde8e8;color:#a00;padding:8px;border-radius:6px;margin-bottom:10px}.w{overflow-x:auto}
@media print{nav,.noprint{display:none}}</style></head><body><nav><?php foreach(Auth::menu() as $r=>$l) echo '<a href="'.h(u($r)).'">'.h($l).'</a>'; if($U=Auth::user()): ?><span style="float:right;color:#fff"><?=h($U['nom'])?> (<?=h($U['role'])?>) <a href="<?=h(u('auth/logout'))?>">Déconnexion</a></span><?php endif; ?></nav>
<main><?=$content?></main>
<script>var t="<?=$_SESSION['csrf']?>";document.querySelectorAll("form[method=post]").forEach(function(f){var i=document.createElement("input");i.type="hidden";i.name="csrf";i.value=t;f.appendChild(i)})</script></body></html>
