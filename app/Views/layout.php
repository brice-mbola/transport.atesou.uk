<!DOCTYPE html><html lang="fr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title><?=h($title??'Rizerie')?></title><style>
body{font:15px system-ui,sans-serif;margin:0;background:#f6f5f0;color:#222}
main{max-width:1000px;margin:auto;padding:16px}.card{background:#fff;border:1px solid #ddd;border-radius:10px;padding:14px;margin-bottom:16px}
.g{display:grid;grid-template-columns:repeat(auto-fit,minmax(190px,1fr));gap:10px}.k b{display:block;font-size:1.3em}
table{width:100%;border-collapse:collapse}td,th{padding:6px;border-bottom:1px solid #eee;text-align:left}input,select,button{font:inherit;padding:6px;margin:2px}
button{background:#2f7d4f;color:#fff;border:0;border-radius:6px;cursor:pointer}.late{color:#c0392b;font-weight:600}.err{background:#fde8e8;color:#a00;padding:8px;border-radius:6px;margin-bottom:10px}.w{overflow-x:auto}
nav{background:#2f7d4f;padding:8px 10px;display:flex;flex-wrap:wrap;align-items:center;gap:8px 12px}
nav .lk{display:flex;flex-wrap:wrap;gap:6px;align-items:center}
nav .lk a{color:#fff;text-decoration:none;font-weight:600;font-size:15px;line-height:1.2;padding:8px 13px;border:1px solid rgba(255,255,255,.55);border-radius:8px;background:rgba(0,0,0,.12);margin:0}
nav .lk a:hover{background:rgba(255,255,255,.22)}
nav .lk a.on{background:#fff;color:#1f5a38;border-color:#fff;font-weight:700;box-shadow:0 1px 3px rgba(0,0,0,.25)}
.mb{display:none;background:#1f5a38;color:#fff;font-size:1.05em;padding:11px 14px;border:1px solid rgba(255,255,255,.55);border-radius:8px}
.nm{margin-left:auto;color:#fff;font-size:14px}.nm a{white-space:nowrap}
.sd.neg{color:#1f6fb2;font-weight:700}.sd.pos{color:#222;font-weight:700}.sd.zero{color:#777}
@media(max-width:720px){.mb{display:block;width:100%;text-align:left}nav{display:block}nav .lk{display:none;margin-top:8px;flex-direction:column;align-items:stretch;gap:0;border:1px solid rgba(255,255,255,.55);border-radius:8px;overflow:hidden}nav.open .lk{display:flex}nav .lk a{display:block;padding:14px 12px;border:0;border-bottom:1px solid rgba(255,255,255,.35);border-radius:0;background:transparent;font-size:16px}nav .lk a:last-child{border-bottom:0}nav .lk a.on{background:#fff;color:#1f5a38}nav .nm.lk{margin-top:10px;border:0;overflow:visible;color:#fff}nav .nm.lk a{border:1px solid rgba(255,255,255,.55);border-radius:8px;text-align:center;margin-top:6px;border-bottom:1px solid rgba(255,255,255,.55)}
main{padding:10px}.card{padding:10px}.card input:not([type=checkbox]):not([type=radio]),.card select,.card button,.card textarea{width:100%;box-sizing:border-box;margin:4px 0}.g{grid-template-columns:1fr 1fr}table{font-size:14px}td,th{padding:5px 4px}}
@media print{nav,.noprint{display:none}}</style></head><body><nav id="nv"><button type="button" class="mb" onclick="document.getElementById('nv').classList.toggle('open')">☰ Menu</button><span class="lk"><?php $M=Auth::menu(); $cur=(string)($_GET['r']??''); $sg=function($x){ return explode('/',$x)[0]; }; $AL=['caisse'=>'caisse/index','credit'=>'credit/index']; $act=null; if(isset($M[$cur])) $act=$cur; else { $k=$AL[$sg($cur)]??null; if($k&&isset($M[$k])) $act=$k; else foreach($M as $r=>$l) if($sg($r)===$sg($cur)){ $act=$r; break; } } foreach($M as $r=>$l) echo '<a href="'.h(u($r)).'"'.($r===$act?' class="on" aria-current="page"':'').'>'.h($l).'</a>'; ?></span><?php if($U=Auth::user()): ?><span class="nm lk"><?=h($U['nom'])?> (<?=h($U['role'])?>) <a href="<?=h(u('auth/logout'))?>">Déconnexion</a></span><?php endif; ?></nav>
<main><?=$content?></main>
<script>var t="<?=$_SESSION['csrf']?>";document.querySelectorAll("form[method=post]").forEach(function(f){var i=document.createElement("input");i.type="hidden";i.name="csrf";i.value=t;f.appendChild(i)})</script></body></html>
