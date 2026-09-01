<?php
declare(strict_types=1);
define('ROOT_PATH', dirname(__DIR__));
define('CONFIG_FILE', ROOT_PATH . '/config/config.php');
if (!is_file(CONFIG_FILE)) {
    $uri=$_SERVER['REQUEST_URI']??'';
    if(!str_contains($uri,'/install/')) { header('Location: install/'); exit; }
    return;
}
require_once ROOT_PATH.'/app/Database.php';
require_once ROOT_PATH.'/app/Helpers.php';
$cfg=require CONFIG_FILE;
date_default_timezone_set($cfg['timezone']??'Europe/London');
$secure=(!empty($_SERVER['HTTPS'])&&$_SERVER['HTTPS']!=='off');
if(session_status()!==PHP_SESSION_ACTIVE){
    session_name('vlc_admin');
    session_set_cookie_params(['lifetime'=>0,'path'=>'/','secure'=>$secure,'httponly'=>true,'samesite'=>'Lax']);
    session_start();
}
require_once ROOT_PATH.'/app/Settings.php';
require_once ROOT_PATH.'/app/Auth.php';
require_once ROOT_PATH.'/app/Mailer.php';
require_once ROOT_PATH.'/app/Upload.php';
require_once ROOT_PATH.'/app/CmsUpgrade.php';
require_once ROOT_PATH.'/app/PluginManager.php';
require_once ROOT_PATH.'/app/View.php';

// Safe, idempotent upgrades for existing VLC databases. No manual SQL import is required.
CmsUpgrade::run();
Settings::ensureCmsSettings();
PluginManager::bootActive();
