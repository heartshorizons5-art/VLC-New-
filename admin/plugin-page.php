<?php
require dirname(__DIR__).'/app/bootstrap.php';
Auth::require();
$slug=(string)($_GET['page']??'');
$page=PluginManager::adminPage($slug);
if(!$page){ http_response_code(404); exit('Plugin admin page not found. Make sure the plugin is active.'); }
$adminTitle=$page['label'];
require __DIR__.'/_header.php';
try { call_user_func($page['callback']); }
catch(Throwable $e){ echo '<div class="notice error">'.h('Plugin page error: '.$e->getMessage()).'</div>'; }
require __DIR__.'/_footer.php';
