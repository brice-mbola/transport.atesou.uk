<?php
// Envoi d'e-mails par SMTP (sans bibliothèque). Variables d'environnement du service web :
//   SMTP_HOST (ex. mail = conteneur Mailpit ; vide = envoi désactivé), SMTP_PORT (défaut 1025),
//   SMTP_USER / SMTP_PASSWORD (facultatifs), MAIL_FROM (défaut no-reply@atesou.uk), MAIL_FROM_NAME (défaut : nom de l'entreprise)
class Mailer {
  static function enabled(){ return (string)getenv('SMTP_HOST')!==''; }
  static function valid($a){ return is_string($a) && strlen($a)<=160 && filter_var($a,FILTER_VALIDATE_EMAIL)!==false && !preg_match('/[\r\n]/',$a); }
  private static function clean($s){ return trim(preg_replace('/[\x00-\x1F\x7F]+/',' ',(string)$s)); }
  private static function enc($s){ $s=self::clean($s); return preg_match('/[^\x20-\x7E]/',$s)?'=?UTF-8?B?'.base64_encode($s).'?=':$s; }
  private static function addr($email,$name=''){ $name=self::clean($name); return $name===''?"<$email>":'"'.str_replace(['\\','"'],['\\\\','\\"'],self::enc($name)).'" <'.$email.'>'; }
  private static function rd($f){ $out=''; while(($l=fgets($f,1024))!==false){ $out.=$l; if(strlen($l)<4||$l[3]!=='-') break; } if($out==='') throw new Exception('Le serveur de mail ne répond pas'); return $out; }
  private static function cmd($f,$c,$ok){ fwrite($f,$c."\r\n"); $r=self::rd($f); if(!in_array((int)substr($r,0,3),(array)$ok,true)) throw new Exception('Serveur de mail : '.trim(substr($r,0,120))); return $r; }
  /** $att = [['nom'=>'fichier.pdf','type'=>'application/pdf','data'=>binaire], ...] */
  static function send($to,$subject,$text,$opt=[]){
    if(!self::enabled()) throw new Exception('Envoi de mail non configuré (SMTP_HOST)');
    if(!self::valid($to)) throw new Exception('Adresse e-mail invalide');
    $from=getenv('MAIL_FROM')?:'no-reply@atesou.uk'; if(!self::valid($from)) throw new Exception('MAIL_FROM invalide');
    $fromName=$opt['fromName']??(getenv('MAIL_FROM_NAME')?:cfg('entreprise','Rizerie'));
    $b='=_'.bin2hex(random_bytes(12));
    $h='Date: '.date('r')."\r\nFrom: ".self::addr($from,$fromName)."\r\nTo: <$to>\r\nSubject: ".self::enc($subject)."\r\nMessage-ID: <".bin2hex(random_bytes(10)).'@'.(substr(strrchr($from,'@'),1)?:'localhost').">\r\nMIME-Version: 1.0\r\n";
    if(!empty($opt['replyTo'])&&self::valid($opt['replyTo'])) $h.='Reply-To: '.self::addr($opt['replyTo'],$opt['replyName']??'')."\r\n";
    $att=$opt['attachments']??[];
    $body=chunk_split(base64_encode(str_replace(["\r\n","\r"],"\n",$text)),76,"\r\n");
    if($att){ $h.="Content-Type: multipart/mixed; boundary=\"$b\"\r\n\r\n";
      $m="--$b\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n$body";
      foreach($att as $a){ $n=preg_replace('/[^A-Za-z0-9._-]/','_',$a['nom']); $m.="--$b\r\nContent-Type: ".($a['type']??'application/octet-stream')."; name=\"$n\"\r\nContent-Disposition: attachment; filename=\"$n\"\r\nContent-Transfer-Encoding: base64\r\n\r\n".chunk_split(base64_encode($a['data']),76,"\r\n"); }
      $m.="--$b--\r\n"; }
    else { $h.="Content-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n"; $m=$body; }
    $data=$h.$m; $data=preg_replace('/^\./m','..',$data);   // protection du point en début de ligne
    $f=@fsockopen(getenv('SMTP_HOST'),(int)(getenv('SMTP_PORT')?:1025),$en,$es,6);
    if(!$f) throw new Exception('Serveur de mail injoignable');
    stream_set_timeout($f,15);
    try{
      $g=self::rd($f); if((int)substr($g,0,3)!==220) throw new Exception('Réponse inattendue du serveur de mail');
      self::cmd($f,'EHLO '.(gethostname()?:'rizerie'),250);
      if((string)getenv('SMTP_USER')!==''){ self::cmd($f,'AUTH LOGIN',334); self::cmd($f,base64_encode(getenv('SMTP_USER')),334); self::cmd($f,base64_encode((string)getenv('SMTP_PASSWORD')),235); }
      self::cmd($f,"MAIL FROM:<$from>",250); self::cmd($f,"RCPT TO:<$to>",[250,251]); self::cmd($f,'DATA',354);
      fwrite($f,$data."\r\n.\r\n"); $r=self::rd($f); if((int)substr($r,0,3)!==250) throw new Exception('Message refusé : '.trim(substr($r,0,120)));
      @fwrite($f,"QUIT\r\n");
    } finally { fclose($f); }
    return true; }
}
