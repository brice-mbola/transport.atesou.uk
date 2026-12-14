<?php
define('ROOT', __DIR__);
spl_autoload_register(function($c){ foreach(['Core','Models','Controllers'] as $d){ $f=ROOT."/app/$d/$c.php"; if(is_file($f)){ require $f; return; } } });
require ROOT.'/app/helpers.php';
App::run();
