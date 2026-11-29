<?php
require_once __DIR__ . '/auth.php';
require_admin();
require_once __DIR__ . '/backup_lib.php';
$name=(string)($_GET['name']??'');$file=(string)($_GET['file']??'');
if(!preg_match('/^\d{4}-\d{2}-\d{2}_\d{2}-\d{2}-\d{2}$/',$name)||!in_array($file,['database.sql','uploads.zip','manifest.json'],true)){http_response_code(400);exit('Geçersiz dosya isteği.');}
$root=realpath(backup_root());$path=realpath(backup_root().'/'.$name.'/'.$file);
if(!$root||!$path||strpos($path,$root.DIRECTORY_SEPARATOR)!==0||!is_file($path)||is_link($path)){http_response_code(404);exit('Yedek dosyası bulunamadı.');}
$mime=$file==='uploads.zip'?'application/zip':($file==='manifest.json'?'application/json':'application/sql');
header('Content-Type: '.$mime);header('Content-Length: '.filesize($path));header('Content-Disposition: attachment; filename="'.basename($name.'_'.$file).'"');header('X-Content-Type-Options: nosniff');readfile($path);exit;
