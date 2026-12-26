<?php
// Générateur PDF minimal (texte et traits, polices standard : aucune bibliothèque, aucun fichier externe).
// Polices : F1 Helvetica, F2 Helvetica-Bold, F3 Courier, F4 Courier-Bold ; accents français (Windows-1252).
class SimplePdf {
  const W=595.28, H=841.89;
  private $pages=[], $cur='';
  function __construct(){ $this->page(); }
  function page(){ if($this->cur!=='') $this->pages[]=$this->cur; $this->cur=''; }
  private static function t($s){ $s=str_replace(['→','—','–','’','…',"\xC2\xA0","\xE2\x80\xAF"],['->','-','-',"'",'...',' ',' '],(string)$s);
    $s=function_exists('mb_convert_encoding')?mb_convert_encoding($s,'Windows-1252','UTF-8'):utf8_decode($s);
    return str_replace(['\\','(',')',"\r","\n"],['\\\\','\\(','\\)',' ',' '],$s); }
  /** y mesuré depuis le haut de la page */
  function text($x,$y,$s,$size=10,$font=1){ $this->cur.=sprintf("BT /F%d %.1f Tf %.2f %.2f Td (%s) Tj ET\n",$font,$size,$x,self::H-$y,self::t($s)); }
  /** alignement à droite : polices Courier uniquement (largeur fixe) */
  function right($xr,$y,$s,$size=10,$bold=false){ $n=mb_strlen((string)$s); $this->text($xr-$n*0.6*$size,$y,$s,$size,$bold?4:3); }
  function line($x1,$y1,$x2,$y2,$w=0.5,$g=0.6){ $this->cur.=sprintf("%.2f G %.2f w %.2f %.2f m %.2f %.2f l S\n",$g,$w,$x1,self::H-$y1,$x2,self::H-$y2); }
  function rect($x,$y,$w,$h,$g=0.93){ $this->cur.=sprintf("%.2f g %.2f %.2f %.2f %.2f re f 0 g\n",$g,$x,self::H-$y-$h,$w,$h); }
  function output(){ $this->page(); $o=[]; $n=count($this->pages);
    $o[1]='<< /Type /Catalog /Pages 2 0 R >>';
    $kids=[]; for($i=0;$i<$n;$i++) $kids[]=(7+$i*2).' 0 R';
    $o[2]='<< /Type /Pages /Kids ['.implode(' ',$kids).'] /Count '.$n.' >>';
    foreach([3=>'Helvetica',4=>'Helvetica-Bold',5=>'Courier',6=>'Courier-Bold'] as $k=>$f) $o[$k]='<< /Type /Font /Subtype /Type1 /BaseFont /'.$f.' /Encoding /WinAnsiEncoding >>';
    foreach($this->pages as $i=>$c){ $p=7+$i*2;
      $o[$p]='<< /Type /Page /Parent 2 0 R /MediaBox [0 0 '.self::W.' '.self::H.'] /Resources << /Font << /F1 3 0 R /F2 4 0 R /F3 5 0 R /F4 6 0 R >> >> /Contents '.($p+1).' 0 R >>';
      $o[$p+1]="<< /Length ".strlen($c)." >>\nstream\n".$c."endstream"; }
    ksort($o); $out="%PDF-1.4\n"; $off=[];
    foreach($o as $k=>$b){ $off[$k]=strlen($out); $out.="$k 0 obj\n$b\nendobj\n"; }
    $x=strlen($out); $m=max(array_keys($o))+1; $out.="xref\n0 $m\n0000000000 65535 f \n";
    for($k=1;$k<$m;$k++) $out.=sprintf("%010d 00000 n \n",$off[$k]);
    return $out."trailer\n<< /Size $m /Root 1 0 R >>\nstartxref\n$x\n%%EOF\n"; }
}
