<?php
Auth::require();
$admin=Auth::user();
$adminTitle=$adminTitle??'Dashboard';
$menu=[
    ['index.php','Dashboard'],
    ['pages.php','Pages'],
    ['navigation.php','Navigation'],
    ['mega-menus.php','Mega Menus'],
    ['header-footer.php','Header & Footer'],
    ['logos.php','Partner Logos'],
    ['languages.php','Languages'],
    ['media.php','Media'],
    ['submissions.php','Submissions'],
    ['popup-form.php','Popup Form'],
    ['settings.php','Website Settings'],
    ['plugins.php','Plugins'],
    ['users.php','Admin Users']
];
$menu=apply_filters('vlc_admin_menu',$menu);
foreach(PluginManager::adminPages() as $pluginPage){
    $menu[]=['plugin-page.php?page='.rawurlencode($pluginPage['slug']),$pluginPage['label']];
}
$current=basename($_SERVER['PHP_SELF']);
$currentPluginPage=(string)($_GET['page']??'');
?><!doctype html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow"><title><?=h($adminTitle)?> · VLC Admin</title><link rel="stylesheet" href="<?=h(versioned_asset_url('assets/admin/admin.css'))?>"><?php do_action('vlc_admin_head',$current); ?></head><body><div class="admin-shell"><aside class="admin-side"><a class="admin-brand" href="<?=h(base_url('admin/'))?>"><span>VLC</span><strong>Website Admin</strong></a><nav><?php foreach($menu as $m): $href=(string)$m[0]; $label=(string)$m[1]; $file=strtok($href,'?'); $isActive=$current===$file; if($current==='plugin-page.php' && str_contains($href,'page='.rawurlencode($currentPluginPage)))$isActive=true; ?><a href="<?=h(base_url('admin/'.$href))?>" class="<?=$isActive?'active':''?>"><?=h($label)?></a><?php endforeach; ?></nav><div class="admin-side-foot"><a href="<?=h(base_url('index.html'))?>" target="_blank">View website ↗</a><a href="<?=h(base_url('admin/logout.php'))?>">Log out</a></div></aside><main class="admin-main"><header class="admin-top"><div><span>Virtual Learning College</span><h1><?=h($adminTitle)?></h1></div><div class="admin-user"><?=h($admin['name']??'Admin')?></div></header><?php if($x=flash('success')):?><div class="notice success"><?=h($x)?></div><?php endif;?><?php if($x=flash('error')):?><div class="notice error"><?=h($x)?></div><?php endif;?>
