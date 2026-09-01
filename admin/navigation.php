<?php
require dirname(__DIR__).'/app/bootstrap.php';
Auth::require();
$pdo=Database::connection();
CmsUpgrade::run();

function nav_admin_resequence(PDO $pdo, ?int $parentId): void {
    if($parentId===null){$q=$pdo->query('SELECT id FROM nav_items WHERE parent_id IS NULL ORDER BY sort_order,id');}
    else{$q=$pdo->prepare('SELECT id FROM nav_items WHERE parent_id=? ORDER BY sort_order,id');$q->execute([$parentId]);}
    $ids=$q->fetchAll(PDO::FETCH_COLUMN);$u=$pdo->prepare('UPDATE nav_items SET sort_order=?,updated_at=NOW() WHERE id=?');
    foreach($ids as $i=>$id)$u->execute([($i+1)*10,(int)$id]);
}
function nav_admin_parent(PDO $pdo,int $id): ?int {
    $q=$pdo->prepare('SELECT parent_id FROM nav_items WHERE id=?');$q->execute([$id]);$v=$q->fetchColumn();return $v===false||$v===null?null:(int)$v;
}

if(is_post()){
    require_csrf();
    $action=(string)($_POST['action']??'save');
    try{
        if($action==='delete'){
            $deleteId=(int)$_POST['id'];
            $oldParent=nav_admin_parent($pdo,$deleteId);
            $pdo->prepare('DELETE FROM nav_items WHERE id=? OR parent_id=?')->execute([$deleteId,$deleteId]);
            if(Database::tableExists('mega_menus'))$pdo->prepare('DELETE FROM mega_menus WHERE parent_nav_id=?')->execute([$deleteId]);
            nav_admin_resequence($pdo,$oldParent);flash('success','Navigation item deleted.');redirect('navigation.php');
        }
        if($action==='quick_move'){
            $itemId=(int)($_POST['item_id']??0);$target=(string)($_POST['target_parent']??'top');
            $oldParent=nav_admin_parent($pdo,$itemId);
            $childCount=$pdo->prepare('SELECT COUNT(*) FROM nav_items WHERE parent_id=?');$childCount->execute([$itemId]);
            if((int)$childCount->fetchColumn()>0 && $target!=='top')throw new RuntimeException('A menu that already contains child cards must stay top-level. Move its child cards first.');
            $newParent=$target==='top'?null:(int)$target;
            if($newParent===$itemId)throw new RuntimeException('A menu item cannot be its own parent.');
            if($newParent!==null){$c=$pdo->prepare('SELECT COUNT(*) FROM nav_items WHERE id=? AND parent_id IS NULL');$c->execute([$newParent]);if(!(int)$c->fetchColumn())throw new RuntimeException('Choose a valid top-level mega menu.');}
            $maxSql=$newParent===null?'SELECT COALESCE(MAX(sort_order),0) FROM nav_items WHERE parent_id IS NULL':'SELECT COALESCE(MAX(sort_order),0) FROM nav_items WHERE parent_id=?';
            $m=$pdo->prepare($maxSql);$m->execute($newParent===null?[]:[$newParent]);$order=(int)$m->fetchColumn()+10;
            $u=$pdo->prepare('UPDATE nav_items SET parent_id=?,sort_order=?,updated_at=NOW() WHERE id=?');$u->execute([$newParent,$order,$itemId]);
            nav_admin_resequence($pdo,$oldParent);nav_admin_resequence($pdo,$newParent);flash('success',$newParent===null?'Item moved to the main navigation.':'Item moved into the selected mega menu.');redirect('navigation.php');
        }
        if($action==='reorder'){
            $itemId=(int)($_POST['item_id']??0);$direction=(string)($_POST['direction']??'up');$parent=nav_admin_parent($pdo,$itemId);
            if($parent===null){$q=$pdo->query('SELECT id FROM nav_items WHERE parent_id IS NULL ORDER BY sort_order,id');}
            else{$q=$pdo->prepare('SELECT id FROM nav_items WHERE parent_id=? ORDER BY sort_order,id');$q->execute([$parent]);}
            $ids=array_map('intval',$q->fetchAll(PDO::FETCH_COLUMN));$idx=array_search($itemId,$ids,true);$swap=$direction==='down'?$idx+1:$idx-1;
            if($idx!==false && isset($ids[$swap])){$tmp=$ids[$idx];$ids[$idx]=$ids[$swap];$ids[$swap]=$tmp;$u=$pdo->prepare('UPDATE nav_items SET sort_order=?,updated_at=NOW() WHERE id=?');foreach($ids as $i=>$navId)$u->execute([($i+1)*10,$navId]);}
            redirect('navigation.php');
        }
        if($action==='set_mega_mode'){
            $parentId=(int)($_POST['parent_id']??0);$enabled=!empty($_POST['mega_enabled']);
            $q=$pdo->prepare('SELECT label FROM nav_items WHERE id=? AND parent_id IS NULL');$q->execute([$parentId]);$label=$q->fetchColumn();if(!$label)throw new RuntimeException('Top-level navigation item not found.');
            $q=$pdo->prepare('INSERT INTO mega_menus(parent_nav_id,title,description,image_path,image_alt,is_enabled,created_at,updated_at) VALUES(?,?,?,?,?,?,NOW(),NOW()) ON DUPLICATE KEY UPDATE is_enabled=VALUES(is_enabled),updated_at=NOW()');
            $q->execute([$parentId,Settings::get('mega_menu_title','Discover '.$label),Settings::get('mega_menu_text',''),Settings::get('mega_menu_image','assets/images/online-learning-collage.jpg'),Settings::get('mega_menu_image_alt',(string)$label),$enabled?1:0]);
            flash('success',$enabled?'Mega menu enabled. Add or move child items into it below.':'Mega menu disabled. The top-level item now behaves as a normal link.');redirect('navigation.php');
        }

        $id=(int)($_POST['id']??0);$parentRaw=(string)($_POST['parent_id']??'');$parentId=$parentRaw!==''?(int)$parentRaw:null;
        if($id && $parentId===$id)throw new RuntimeException('A navigation item cannot be its own parent.');
        if($parentId!==null){$c=$pdo->prepare('SELECT COUNT(*) FROM nav_items WHERE id=? AND parent_id IS NULL');$c->execute([$parentId]);if(!(int)$c->fetchColumn())throw new RuntimeException('Child cards can only be placed inside a top-level menu.');}
        if($id){$c=$pdo->prepare('SELECT COUNT(*) FROM nav_items WHERE parent_id=?');$c->execute([$id]);if((int)$c->fetchColumn()>0 && $parentId!==null)throw new RuntimeException('This item already contains child cards, so it must remain top-level.');}
        $url=trim((string)($_POST['url']??''));if($url==='')$url='#';
        $vals=[$parentId,trim((string)($_POST['label']??'')),$url,trim((string)($_POST['description']??'')),(int)($_POST['sort_order']??0),!empty($_POST['is_active'])?1:0,!empty($_POST['new_tab'])?1:0];
        if($vals[1]==='')throw new RuntimeException('Menu label is required.');
        if($id){$oldParent=nav_admin_parent($pdo,$id);$q=$pdo->prepare('UPDATE nav_items SET parent_id=?,label=?,url=?,description=?,sort_order=?,is_active=?,new_tab=?,updated_at=NOW() WHERE id=?');$q->execute([...$vals,$id]);nav_admin_resequence($pdo,$oldParent);}
        else{$q=$pdo->prepare('INSERT INTO nav_items(parent_id,label,url,description,sort_order,is_active,new_tab,created_at,updated_at) VALUES(?,?,?,?,?,?,?,NOW(),NOW())');$q->execute($vals);$id=(int)$pdo->lastInsertId();}
        nav_admin_resequence($pdo,$parentId);flash('success','Navigation saved.');redirect('navigation.php');
    }catch(Throwable $e){flash('error',$e->getMessage());redirect('navigation.php');}
}

$rows=$pdo->query('SELECT n.*,p.label parent_label,(SELECT COUNT(*) FROM nav_items c WHERE c.parent_id=n.id) child_count FROM nav_items n LEFT JOIN nav_items p ON p.id=n.parent_id ORDER BY n.parent_id IS NOT NULL,COALESCE(n.parent_id,n.id),n.sort_order,n.id')->fetchAll();
$parents=$pdo->query('SELECT n.id,n.label,n.url,n.description,n.new_tab,n.sort_order,n.is_active,COALESCE(m.is_enabled,CASE WHEN EXISTS(SELECT 1 FROM nav_items cx WHERE cx.parent_id=n.id) THEN 1 ELSE 0 END) mega_enabled,(SELECT COUNT(*) FROM nav_items c WHERE c.parent_id=n.id) child_count FROM nav_items n LEFT JOIN mega_menus m ON m.parent_nav_id=n.id WHERE n.parent_id IS NULL ORDER BY n.sort_order,n.id')->fetchAll();
$childrenByParent=[];foreach($rows as $row)if($row['parent_id'])$childrenByParent[(int)$row['parent_id']][]=$row;
$adminTitle='Navigation Builder';require __DIR__.'/_header.php';
?>
<section class="admin-card"><div class="card-head"><div><h2>Header menu structure</h2><p>A top-level item can be a normal/internal/external link or a full mega menu. Move any child card between mega menus without changing its page.</p></div><a class="admin-btn" href="mega-menus.php">Design Mega Menus</a></div>
<div class="nav-builder"><?php foreach($parents as $p): ?><article class="nav-parent-card"><div class="nav-parent-head"><div><span class="drag-handle">⋮⋮</span><div><strong><?=h($p['label'])?></strong><small><?=preg_match('#^https?://#i',$p['url'])?'External link':h($p['url'])?></small></div></div><div class="actions"><form method="post" class="inline-form"><?=csrf_field()?><input type="hidden" name="action" value="reorder"><input type="hidden" name="item_id" value="<?=$p['id']?>"><button class="admin-btn small" name="direction" value="up" title="Move up">↑</button><button class="admin-btn small" name="direction" value="down" title="Move down">↓</button></form><button class="admin-btn small" data-edit-nav='<?=h(json_encode(array_merge($p,['parent_id'=>null]),JSON_HEX_APOS|JSON_HEX_QUOT))?>'>Edit</button></div></div>
<form method="post" class="mega-mode-row"><?=csrf_field()?><input type="hidden" name="action" value="set_mega_mode"><input type="hidden" name="parent_id" value="<?=$p['id']?>"><label class="toggle"><input type="checkbox" name="mega_enabled" value="1"<?=$p['mega_enabled']?' checked':''?> onchange="this.form.submit()"><span><?=$p['mega_enabled']?'Mega menu enabled':'Normal link'?></span></label><a href="mega-menus.php?parent=<?=$p['id']?>">Edit design</a></form>
<div class="nav-child-list"><?php foreach($childrenByParent[(int)$p['id']]??[] as $child): ?><div class="nav-child-row"><div><strong><?=h($child['label'])?></strong><small><?=h($child['description'])?></small></div><div class="actions"><form method="post" class="inline-form"><?=csrf_field()?><input type="hidden" name="action" value="reorder"><input type="hidden" name="item_id" value="<?=$child['id']?>"><button class="admin-btn small" name="direction" value="up">↑</button><button class="admin-btn small" name="direction" value="down">↓</button></form><button class="admin-btn small" data-edit-nav='<?=h(json_encode($child,JSON_HEX_APOS|JSON_HEX_QUOT))?>'>Edit</button></div></div><?php endforeach; ?><?php if(empty($childrenByParent[(int)$p['id']])):?><div class="nav-empty">No child cards. Turn on Mega menu and move items here if needed.</div><?php endif; ?></div></article><?php endforeach; ?></div></section>

<section class="admin-card"><div class="card-head"><div><h2>Move an item</h2><p>Use this to switch a normal navigation item into a mega-menu card, move a card to another mega menu, or return it to the main header.</p></div></div><form method="post" class="move-nav-form"><?=csrf_field()?><input type="hidden" name="action" value="quick_move"><label>Item<select name="item_id" required><option value="">Choose item</option><?php foreach($rows as $r):?><option value="<?=$r['id']?>"><?=h(($r['parent_label']?$r['parent_label'].' → ':'').$r['label'])?></option><?php endforeach;?></select></label><span class="move-arrow">→</span><label>Move to<select name="target_parent"><option value="top">Main / top-level navigation</option><?php foreach($parents as $p):?><option value="<?=$p['id']?>">Mega menu: <?=h($p['label'])?></option><?php endforeach;?></select></label><button class="admin-btn primary">Move Item</button></form></section>

<section class="admin-card"><div class="card-head"><div><h2>Add / edit menu item</h2><p>External links are supported: paste the full <code>https://...</code> URL and choose Open new tab if required.</p></div></div><form method="post" class="form-stack" id="navForm"><?=csrf_field()?><input type="hidden" name="id" id="navId"><input type="hidden" name="action" value="save"><div class="grid-2"><label>Label<input name="label" id="navLabel" required></label><label>URL<input name="url" id="navUrl" placeholder="about.html or https://example.com" required></label><label>Location<select name="parent_id" id="navParent"><option value="">Main / top-level navigation</option><?php foreach($parents as $p):?><option value="<?=$p['id']?>">Inside mega menu: <?=h($p['label'])?></option><?php endforeach;?></select></label><label>Order<input type="number" name="sort_order" id="navOrder" value="10"></label></div><label>Card description<textarea name="description" id="navDescription" rows="2" placeholder="Shown under the label when this item is inside a mega menu."></textarea></label><div class="inline"><label class="toggle"><input type="checkbox" name="is_active" id="navActive" value="1" checked><span>Active</span></label><label class="toggle"><input type="checkbox" name="new_tab" id="navNewTab" value="1"><span>Open new tab</span></label></div><div class="actions"><button class="admin-btn primary">Save Item</button><button class="admin-btn" type="button" data-nav-clear>Clear / add new</button><button class="admin-btn danger" type="submit" name="action" value="delete" onclick="return confirm('Delete this item and its child cards?')">Delete selected</button></div></form></section>
<?php require __DIR__.'/_footer.php';
