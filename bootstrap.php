<?php
declare(strict_types=1);
session_start(['cookie_httponly'=>true,'cookie_samesite'=>'Lax','cookie_secure'=>!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS']!=='off']);
$c=require __DIR__.'/config.php';
try {$db=new PDO('mysql:host='.$c['host'].';dbname='.$c['database'].';charset=utf8mb4',$c['username'],$c['password'],[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,PDO::ATTR_EMULATE_PREPARES=>false]);} catch(PDOException $e){http_response_code(503);exit('Database unavailable. Import database/resfinder.sql and check config.php.');}
function q($sql,$args=[]){global $db;$s=$db->prepare($sql);$s->execute($args);return $s;}
function h($v){return htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');}
function go($p='home'){header('Location: index.php?p='.$p);exit;}
function user(){return $_SESSION['user']??null;}
function role($r){if((user()['role']??'')!==$r){http_response_code(403);exit('Access denied');}}
function token(){return $_SESSION['csrf']??=bin2hex(random_bytes(32));}
function csrf(){return '<input type="hidden" name="csrf" value="'.h(token()).'">';}
function money($n){return 'R'.number_format((float)$n,0);}
function flash($s){$_SESSION['flash']=$s;}
function prop($id){return q('SELECT * FROM properties WHERE id=?',[$id])->fetch();}
