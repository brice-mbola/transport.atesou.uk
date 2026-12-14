<?php
if(PHP_SAPI!=='cli') exit('CLI uniquement');
define('ROOT',dirname(__DIR__));
spl_autoload_register(function($c){ foreach(['Core','Models'] as $d){ $f=ROOT."/app/$d/$c.php"; if(is_file($f)){ require $f; return; } } });
foreach(['Gestion'=>'gestion','Database'=>'transport'] as $c=>$n){ try{ $c::val('SELECT 1'); echo "  $n : OK\n"; }catch(Throwable $e){ echo "  $n : ECHEC (".$e->getMessage().")\n"; } }
