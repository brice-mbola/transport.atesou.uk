<?php
// Base "transport" : camions, voyages, étapes, caisse de déplacement, paiements de fret
class Database {
  private static $pdo;
  static function pdo(){
    return self::$pdo ??= new PDO('mysql:host='.(getenv('TRANSPORT_DB_HOST')?:(getenv('MYSQL_HOST')?:'db')).';dbname='.(getenv('TRANSPORT_DB_NAME')?:'transport').';charset=utf8mb4',
      getenv('TRANSPORT_DB_USER')?:'transportuser', getenv('TRANSPORT_DB_PASSWORD'), [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]); }
  private static function q($sql,$p){ $s=self::pdo()->prepare($sql); $s->execute($p); return $s; }
  static function all($sql,$p=[]){ return self::q($sql,$p)->fetchAll(); }
  static function one($sql,$p=[]){ return self::q($sql,$p)->fetch(); }
  static function val($sql,$p=[]){ return self::q($sql,$p)->fetchColumn(); }
  static function run($sql,$p=[]){ self::q($sql,$p); return self::pdo()->lastInsertId(); }
  static function tx(callable $f){ $d=self::pdo(); $d->beginTransaction(); try{ $r=$f(); $d->commit(); return $r; }catch(Throwable $e){ if($d->inTransaction()) $d->rollBack(); throw $e; } }
}
