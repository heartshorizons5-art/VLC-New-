<?php
require dirname(__DIR__).'/app/bootstrap.php';
Auth::require();
$pdo=Database::connection();
CmsUpgrade::run();
$parents=$pdo->query('SELECT n.id,n.label,n.url,(SELECT COUNT(*) FROM nav_items c WHERE c.parent_id=n.id) child_count FROM nav_items n WHERE n.parent_id IS NULL ORDER BY n.sort_order,n.id')->fetchAll();
$parentId=(int)($_GET['parent']??$_POST['parent_id']??($parents[0]['id']??0));
$parent=null;foreach($parents as $p){if((int)$p['id']===$parentId){$parent=$p;break;}}
if(!$parent && $parents){$parent=$parents[0];$parentId=(int)$parent['id'];}

function mega_store_image(PDO $pdo,array $file): string {
    $up=Upload::image($file,'media');
    $q=$pdo->prepare('INSERT INTO media(original_name,file_path,mime_type,file_size,alt_text,uploaded_by,created_at) VALUES(?,?,?,?,?,?,NOW())');
    $q->execute([$up['original_name'],$up['path'],$up['mime'],$up['size'],'',Auth::id()]);
    return $up['path'];
}
if(is_post()){
    require_csrf();
    try{
        $action=(string)($_POST['action']??'save');
        if($action==='move_child'){
            $childId=(int)($_POST['child_id']??0);$target=(string)($_POST['target_parent']??'top');
            $newParent=$target==='top'?null:(int)$target;
            if($newParent!==null){$c=$pdo->prepare('SELECT COUNT(*) FROM nav_items WHERE id=? AND parent_id IS NULL');$c->execute([$newParent]);if(!(int)$c->fetchColumn())throw new RuntimeException('Choose a valid top-level menu.');}
            $maxSql=$newParent===null?'SELECT COALESCE(MAX(sort_order),0) FROM nav_items WHERE parent_id IS NULL':'SELECT COALESCE(MAX(sort_order),0) FROM nav_items WHERE parent_id=?';$m=$pdo->prepare($maxSql);$m->execute($newParent===null?[]:[$newParent]);
            $u=$pdo->prepare('UPDATE nav_items SET parent_id=?,sort_order=?,updated_at=NOW() WHERE id=?');$u->execute([$newParent,(int)$m->fetchColumn()+10,$childId]);
            flash('success',$newParent===null?'Card moved back to the main navigation.':'Card moved to the selected mega menu.');redirect('mega-menus.php?parent='.$parentId);
        }
        if(!$parent)throw new RuntimeException('Navigation parent not found.');
        $imagePath=trim((string)($_POST['image_path']??''));
        if(isset($_FILES['image_file']) && ($_FILES['image_file']['error']??UPLOAD_ERR_NO_FILE)!==UPLOAD_ERR_NO_FILE)$imagePath=mega_store_image($pdo,$_FILES['image_file']);
        $q=$pdo->prepare('INSERT INTO mega_menus(parent_nav_id,title,description,image_path,image_alt,is_enabled,created_at,updated_at) VALUES(?,?,?,?,?,?,NOW(),NOW()) ON DUPLICATE KEY UPDATE title=VALUES(title),description=VALUES(description),image_path=VALUES(image_path),image_alt=VALUES(image_alt),is_enabled=VALUES(is_enabled),updated_at=NOW()');
        $q->execute([$parentId,trim((string)($_POST['title']??'')),trim((string)($_POST['description']??'')),$imagePath,trim((string)($_POST['image_alt']??'')),!empty($_POST['is_enabled'])?1:0]);
        audit('update','mega_menu',(string)$parentId,['parent_label'=>$parent['label']]);flash('success','Mega menu saved.');redirect('mega-menus.php?parent='.$parentId);
    }catch(Throwable $e){flash('error',$e->getMessage());redirect('mega-menus.php?parent='.$parentId);}
}

$row=null;if($parentId){$q=$pdo->prepare('SELECT * FROM mega_menus WHERE parent_nav_id=?');$q->execute([$parentId]);$row=$q->fetch()?:null;}
$data=['title'=>$row['title']??Settings::get('mega_menu_title','Discover VLC'),'description'=>$row['description']??Settings::get('mega_menu_text','Explore our mission, values, support and curriculum pathways.'),'image_path'=>$row['image_path']??Settings::get('mega_menu_image','assets/images/online-learning-collage.jpg'),'image_alt'=>$row['image_alt']??Settings::get('mega_menu_image_alt',Settings::get('site_name')),'is_enabled'=>$row?(int)$row['is_enabled']:((int)($parent['child_count']??0)>0?1:0)];
$children=[];if($parentId){$q=$pdo->prepare('SELECT * FROM nav_items WHERE parent_id=? ORDER BY sort_order,id');$q->execute([$parentId]);$children=$q->fetchAll();}
$adminTitle='Mega Menus';require __DIR__.'/_header.php';
?>
<section class="admin-card"><div class="card-head"><div><h2>Choose a header item</h2><p>Any top-level navigation item can be switched between a normal link and a mega menu. Its child cards can be moved to another dropdown at any time.</p></div><a class="admin-btn" href="navigation.php">Navigation Builder</a></div><div class="mega-parent-tabs"><?php foreach($parents as $p):?><a class="admin-btn small<?=$parentId===(int)$p['id']?' primary':''?>" href="mega-menus.php?parent=<?=$p['id']?>"><?=h($p['label'])?> <span>(<?=$p['child_count']?>)</span></a><?php endforeach;?></div></section>
<?php if($parent):?>
<section class="admin-card"><div class="card-head"><div><h2><?=h($parent['label'])?> dropdown design</h2><p>Disable it to make <strong><?=h($parent['label'])?></strong> behave as a normal link. Enable it to display the image panel and child cards.</p></div><a class="admin-btn" target="_blank" href="<?=h(base_url('index.html'))?>">View site ↗</a></div><form method="post" enctype="multipart/form-data" class="form-stack"><?=csrf_field()?><input type="hidden" name="action" value="save"><input type="hidden" name="parent_id" value="<?=$parentId?>"><label class="switch-row mega-master-toggle"><input type="checkbox" name="is_enabled" value="1"<?=$data['is_enabled']?' checked':''?>><span><strong>Enable mega menu</strong><small>Off = normal header link. On = dropdown with media and cards.</small></span></label><div class="grid-2"><label>Mega menu title<input name="title" value="<?=h($data['title'])?>"></label><label>Image alt text<input name="image_alt" value="<?=h($data['image_alt'])?>"></label></div><label>Description<textarea name="description" rows="3"><?=h($data['description'])?></textarea></label><div class="grid-2"><label>Image path or external URL<input name="image_path" value="<?=h($data['image_path'])?>"><small class="setting-help">Example: <code>uploads/media/photo.jpg</code>. Local paths work in localhost and live installs.</small></label><label>Upload / replace image<input type="file" name="image_file" accept="image/*"><small class="setting-help">Uploading here automatically saves the new path.</small></label></div><?php if($data['image_path']):?><div class="mega-image-preview"><img src="<?=h(media_url($data['image_path']))?>" alt=""></div><?php endif;?><div class="actions"><button class="admin-btn primary">Save Mega Menu</button><a class="admin-btn" href="navigation.php">Add / edit links</a></div></form></section>

<section class="admin-card"><div class="card-head"><div><h2>Cards inside <?=h($parent['label'])?></h2><p>Edit card text/URL in Navigation Builder, or move the card directly to another mega menu here.</p></div></div><?php if(!$children):?><div class="help-box">This dropdown has no cards yet. Go to <a href="navigation.php">Navigation Builder</a> and move an item into <strong><?=h($parent['label'])?></strong>.</div><?php else:?><div class="mega-child-admin-grid"><?php foreach($children as $child):?><article class="mega-child-admin-card"><div><strong><?=h($child['label'])?></strong><p><?=h($child['description'])?></p><code><?=h($child['url'])?></code></div><div class="actions"><a class="admin-btn small" href="navigation.php#navForm">Edit details</a></div><form method="post" class="mega-child-move"><?=csrf_field()?><input type="hidden" name="action" value="move_child"><input type="hidden" name="parent_id" value="<?=$parentId?>"><input type="hidden" name="child_id" value="<?=$child['id']?>"><label>Move to<select name="target_parent"><option value="top">Main navigation (normal link)</option><?php foreach($parents as $target):if((int)$target['id']===$parentId)continue;?><option value="<?=$target['id']?>">Mega menu: <?=h($target['label'])?></option><?php endforeach;?></select></label><button class="admin-btn small">Move</button></form></article><?php endforeach;?></div><?php endif;?></section>
<?php endif;?>
<?php require __DIR__.'/_footer.php';
