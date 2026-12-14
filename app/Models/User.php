<?php
class User {
  static function count(){ return (int)Gestion::val('SELECT COUNT(*) FROM users'); }
  static function all(){ return Gestion::all('SELECT * FROM users ORDER BY login'); }
  static function roles(){ return ['admin'=>'Administrateur','comptable'=>'Comptable','stockage'=>'Stockage','convoyeur'=>'Convoyeur']; }
  static function create($login,$nom,$mdp,$role){
    if($login===''||$nom===''||strlen($mdp)<8||!isset(self::roles()[$role])) throw new Exception('Champs invalides (mot de passe : 8 caractères minimum)');
    Gestion::run('INSERT INTO users(login,nom,mdp,role) VALUES(?,?,?,?)',[$login,$nom,password_hash($mdp,PASSWORD_DEFAULT),$role]); }
  static function toggle($id,$self){ if($id===$self) throw new Exception('Vous ne pouvez pas désactiver votre propre compte'); Gestion::run('UPDATE users SET actif=1-actif WHERE id=?',[$id]); }
  static function reset($id,$mdp){ if(strlen($mdp)<8) throw new Exception('Mot de passe : 8 caractères minimum'); Gestion::run('UPDATE users SET mdp=? WHERE id=?',[password_hash($mdp,PASSWORD_DEFAULT),$id]); }
}
