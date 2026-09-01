<?php
require dirname(__DIR__).'/app/bootstrap.php';
Auth::require();
CmsUpgrade::run();

if(is_post()){
    require_csrf();
    $action=$_POST['action']??'';
    try{
        if($action==='activate'||$action==='deactivate'){
            $slug=(string)($_POST['slug']??'');PluginManager::setActive($slug,$action==='activate');audit($action,'plugin',$slug);flash('success','Plugin '.($action==='activate'?'activated.':'deactivated.'));
        }elseif($action==='delete'){
            $slug=(string)($_POST['slug']??'');PluginManager::remove($slug);audit('delete','plugin',$slug);flash('success','Plugin files deleted.');
        }elseif($action==='upload'){
            if(empty($_FILES['plugin_zip']['tmp_name'])) throw new RuntimeException('Choose a plugin ZIP file.');
            if((int)($_FILES['plugin_zip']['size']??0)>10*1024*1024) throw new RuntimeException('Plugin ZIP must be 10 MB or smaller.');
            $name=(string)($_FILES['plugin_zip']['name']??'');if(strtolower(pathinfo($name,PATHINFO_EXTENSION))!=='zip')throw new RuntimeException('Upload a .zip plugin package.');
            $res=PluginManager::installZip((string)$_FILES['plugin_zip']['tmp_name']);if(!$res['ok'])throw new RuntimeException($res['message']);audit('install','plugin',$res['slug']??null);flash('success',$res['message']);
        }
    }catch(Throwable $e){flash('error',$e->getMessage());}
    redirect('plugins.php');
}
$rows=PluginManager::rows();
$adminTitle='Plugins';require __DIR__.'/_header.php';
?>
<section class="admin-card"><div class="card-head"><div><h2>VLC plugin system</h2><p>Add future functionality without editing the core website. A plugin is a folder containing <code>plugin.json</code> and <code>plugin.php</code>.</p></div></div><div class="plugin-help-grid"><div><strong>Install from dashboard</strong><p>Upload a plugin ZIP below and activate it after installation.</p></div><div><strong>Install manually</strong><p>Copy the plugin folder into <code>/plugins/</code>, then return here and activate it.</p></div><div><strong>Safe core updates</strong><p>Plugins can use hooks, filters, shortcodes and their own admin page without replacing VLC core files.</p></div></div></section>
<section class="admin-card"><h2>Install plugin ZIP</h2><form method="post" enctype="multipart/form-data" class="media-upload"><?=csrf_field()?><input type="hidden" name="action" value="upload"><label>Plugin ZIP<input type="file" name="plugin_zip" accept=".zip,application/zip" required></label><div></div><button class="admin-btn primary">Install Plugin</button></form></section>
<section class="admin-card"><div class="card-head"><div><h2>Installed plugins</h2><p>Deactivate a plugin before deleting its files.</p></div></div><div class="plugin-list"><?php foreach($rows as $r):?><article class="plugin-card"><div><div class="plugin-title"><strong><?=h($r['name'])?></strong><span class="status <?=$r['is_active']?'published':'draft'?>"><?=$r['is_active']?'Active':'Inactive'?></span><?php if(!$r['is_installed']):?><span class="status archived">Files missing</span><?php endif;?></div><p><?=h($r['description']??'')?></p><small>Version <?=h($r['version'])?><?=trim((string)$r['author'])!==''?' · '.h($r['author']):''?> · <code><?=h($r['slug'])?></code></small></div><div class="actions"><?php if($r['is_installed']):?><form method="post" class="inline-form"><?=csrf_field()?><input type="hidden" name="slug" value="<?=h($r['slug'])?>"><input type="hidden" name="action" value="<?=$r['is_active']?'deactivate':'activate'?>"><button class="admin-btn <?=$r['is_active']?'':'primary'?>"><?=$r['is_active']?'Deactivate':'Activate'?></button></form><?php if(!$r['is_active']):?><form method="post" class="inline-form" onsubmit="return confirm('Delete this plugin folder?')"><?=csrf_field()?><input type="hidden" name="slug" value="<?=h($r['slug'])?>"><input type="hidden" name="action" value="delete"><button class="admin-btn danger">Delete</button></form><?php endif;?><?php endif;?></div></article><?php endforeach;?><?php if(!$rows):?><p>No plugins installed yet. The included example plugin should appear after copying this upgrade.</p><?php endif;?></div></section>
<section class="admin-card"><h2>Developer API</h2><div class="help-box"><code>add_action('vlc_head', function(){ ... });</code><br><code>add_action('vlc_footer', function(){ ... });</code><br><code>add_filter('vlc_page_html', function($html,$page,$slug){ return $html; });</code><br><code>add_shortcode('my_shortcode', function($attrs,$content){ return '...'; });</code><br><code>register_plugin_admin_page('my-settings','My Plugin', function(){ ... });</code></div></section>
<?php require __DIR__.'/_footer.php';
