<?php
class Gestion {
  private static $pdo;
  static function pdo(){
    return self::$pdo ??= new PDO('mysql:host='.(getenv('MYSQL_HOST')?:'db').';dbname='.(getenv('MYSQL_DATABASE')?:'gestion').';charset=utf8mb4',
      getenv('MYSQL_USER')?:'gestionuser', getenv('MYSQL_PASSWORD'), [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]); }
  private static function q($sql,$p){ $s=self::pdo()->prepare($sql); $s->execute($p); return $s; }
  static function all($sql,$p=[]){ return self::q($sql,$p)->fetchAll(); }
  static function one($sql,$p=[]){ return self::q($sql,$p)->fetch(); }
  static function val($sql,$p=[]){ return self::q($sql,$p)->fetchColumn(); }
  static function run($sql,$p=[]){ self::q($sql,$p); return self::pdo()->lastInsertId(); }
  static function tx(callable $f){ $d=self::pdo(); $d->beginTransaction(); try{ $r=$f(); $d->commit(); return $r; }catch(Throwable $e){ if($d->inTransaction()) $d->rollBack(); throw $e; } }
}
