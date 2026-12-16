<?php
declare(strict_types=1);
ini_set('display_errors','0');
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
function finish(int $code):void {http_response_code($code);echo json_encode(['ok'=>$code===200]);exit;}
$method=$_SERVER['REQUEST_METHOD'];
if($method!=='POST' && $method!=='GET')finish(405);
if($method==='POST'){
 if(($_SERVER['HTTP_ORIGIN']??'')!=='https://tech.vita-agro.com'||($_SERVER['HTTP_X_VITA']??'')!=='survey')finish(403);
 if((int)($_SERVER['CONTENT_LENGTH']??0)>5000)finish(413);
 $d=json_decode(file_get_contents('php://input',false,null,0,5001),true);
 if(!is_array($d)||!is_string($d['country']??null)||!preg_match('/^[A-Z]{2}$/D',$d['country']))finish(400);
 $c=$d['country'];
 if(!in_array($d['kind']??'', ['visit','survey'],true))finish(400);
 if($d['kind']==='survey'){
 $score=$d['score']??0;$goal=$d['goal']??'';$q=$d['need']??'';
 if(!is_int($score)||$score<1||$score>5||!in_array($goal,['Logiciel','Tarifs','Demo','Integration','Support','Autre'],true)||!is_string($q)||strlen($q)>2400)finish(400);
 $q=trim(preg_replace('/[\p{C}\p{Z}]+/u',' ',$q)??'');
 if(strlen($q)<3)finish(400);
 if(preg_match('/^[=+@-]/u',$q))$q="'".$q;
 }
}
umask(0077);
$root=dirname(__DIR__,2);
if(basename(dirname(__DIR__))!=='public_html'||!is_writable($root))finish(503);
$dir=$root.'/vita-tech-retours';
if(!is_dir($dir)&&!@mkdir($dir,0700)&&!is_dir($dir))finish(503);
$lock=fopen($dir.'/.write.lock','c');
if(!$lock||!flock($lock,LOCK_EX))finish(503);
$day=gmdate('Y-m-d');
$vis=$dir.'/pays.csv';$ans=$dir.'/satisfaction.csv';
function lineCSV($f,$row){if(fputcsv($f,$row,';','"','')===false)finish(503);}
foreach([[$vis,['Date UTC','Pays ISO','Visites']],[$ans,['Date UTC','Pays ISO','Note sur 5','Objectif','Besoin']]] as [$file,$header]){
 if(!file_exists($file)){ $f=fopen($file,'x');if(!$f)finish(503);fwrite($f,"\xEF\xBB\xBF");lineCSV($f,$header);fclose($f);}
 if(!is_writable($file))finish(503);
}
if($method==='GET')finish(200);
if($d['kind']==='visit'){
 $f=fopen($vis,'r');$tmp=$vis.'.tmp';$w=fopen($tmp,'w');if(!$f||!$w)finish(503);
 $found=false;while(($row=fgetcsv($f,0,';','"',''))!==false){
 if($row[0]===$day&&$row[1]===$c){$row[2]=(int)$row[2]+1;$found=true;}
 lineCSV($w,$row);}
 if(!$found)lineCSV($w,[$day,$c,1]);
 fclose($f);if(!fclose($w)||!rename($tmp,$vis))finish(503);
}else{
 $f=fopen($ans,'a');if(!$f)finish(503);
 lineCSV($f,[$day,$c,$score,$goal,$q]);if(!fclose($f))finish(503);
}
finish(200);

