<?php
class Camion {
  static function all(){ return Database::all('SELECT * FROM transport_camions ORDER BY actif DESC,immatriculation'); }
  static function actifs(){ return Database::all('SELECT * FROM transport_camions WHERE actif=1 ORDER BY immatriculation'); }
  static function find($id){ return Database::one('SELECT * FROM transport_camions WHERE id=?',[$id]); }
  static function toggle($id){ Database::run('UPDATE transport_camions SET actif=1-actif WHERE id=?',[$id]); }
  static function save($p,$file){
    $im=strtoupper(trim($p['immatriculation']??'')); $de=trim($p['designation']??'')?:null; $id=(int)($p['id']??0);
    if($im==='') throw new Exception("L'immatriculation est obligatoire");
    $photo=self::upload($file);
    if($id){ $old=Database::val('SELECT photo FROM transport_camions WHERE id=?',[$id]);
      if($photo){ Database::run('UPDATE transport_camions SET immatriculation=?,designation=?,photo=? WHERE id=?',[$im,$de,$photo,$id]); if($old) @unlink(ROOT.'/uploads/camions/'.basename($old)); }
      else Database::run('UPDATE transport_camions SET immatriculation=?,designation=? WHERE id=?',[$im,$de,$id]);
    } else Database::run('INSERT INTO transport_camions(immatriculation,designation,photo) VALUES(?,?,?)',[$im,$de,$photo]); }
  static function upload($f){
    if(!$f||($f['error']??UPLOAD_ERR_NO_FILE)===UPLOAD_ERR_NO_FILE) return null;
    if($f['error']!==UPLOAD_ERR_OK||$f['size']>2*1024*1024) throw new Exception('Échec du téléversement (image de 2 Mo maximum)');
    $mime=(new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']); $ext=['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'][$mime]??null;
    if(!$ext||!@getimagesize($f['tmp_name'])) throw new Exception('Image JPG, PNG ou WebP requise');
    $dir=ROOT.'/uploads/camions'; if(!is_dir($dir)) @mkdir($dir,0775,true); $name=bin2hex(random_bytes(8)).'.'.$ext;
    if(!move_uploaded_file($f['tmp_name'],"$dir/$name")) throw new Exception("Impossible d'enregistrer l'image (droits du dossier uploads)");
    return $name; }
}
