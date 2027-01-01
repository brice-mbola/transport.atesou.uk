<?php
class Auth {
  static function user(){ return $_SESSION['u']??null; }
  static function can($roles){ $u=self::user(); return $u && ($u['role']==='admin' || in_array($u['role'],$roles)); }
  static function attempt($login,$pass){
    $u=Gestion::one('SELECT * FROM users WHERE login=? AND actif=1',[$login]);
    if($u && password_verify($pass,$u['mdp'])){ session_regenerate_id(true); $_SESSION['u']=['id'=>(int)$u['id'],'nom'=>$u['nom'],'role'=>$u['role'],'emp'=>(int)($u['employe_id']??0)]; return true; }
    usleep(600000); return false; }
  static function logout(){ $_SESSION=[]; session_destroy(); }
  static function menu(){ $m=[]; if(!self::user()) return $m; if(self::can(['convoyeur'])){ $m['voyage/index']='Voyages'; $m['caisse/index']=self::can([])?'Caisses de déplacement':'Ma caisse'; $m['gps/index']='Suivi GPS'; } if(self::can([])){ $m['camion/index']='Camions'; $m['credit/index']='Soldes clients'; $m['prime/bareme']='Barème des primes'; } $u=self::user(); if(!empty($u['emp'])||$u['role']==='chauffeur') $m['compte/index']='Mon solde'; return $m; }
}
