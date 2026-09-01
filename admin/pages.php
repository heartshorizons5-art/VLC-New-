<?php
require dirname(__DIR__).'/app/bootstrap.php';
Auth::require();
$pdo=Database::connection();
$systemSlugs=['home','about','my-vision','british-values','core-values','curriculum','college-policies','contact','get-help'];

if(is_post()){
    require_csrf();
    $action=$_POST['action']??'create';
    if($action==='create'){
        $title=trim((string)($_POST['title']??''));
        $slug=clean_slug((string)($_POST['slug']??$title));
        if($title===''||$slug===''){ flash('error','Enter a page title and valid slug.'); redirect('pages.php'); }
        if($slug==='home'){ flash('error','The slug home is reserved.'); redirect('pages.php'); }
        $check=$pdo->prepare('SELECT COUNT(*) FROM pages WHERE slug=?');$check->execute([$slug]);
        if((int)$check->fetchColumn()>0){ flash('error','That page slug already exists.'); redirect('pages.php'); }
        $template=$_POST['template']??'simple';
        $body=$template==='blank' ? '' : '<section class="page-hero"><div class="container"><span class="eyebrow">Virtual Learning College</span><h1>'.h($title).'</h1><p>Add your page introduction here.</p></div></section>\n<section class="section"><div class="container prose"><h2>'.h($title).'</h2><p>Edit this content from Admin → Pages.</p></div></section>';
        $q=$pdo->prepare('INSERT INTO pages(slug,title,meta_title,meta_description,body_html,is_published,updated_at,created_at) VALUES(?,?,?,?,?,1,NOW(),NOW())');
        $q->execute([$slug,$title,'','',$body]);
        $id=(int)$pdo->lastInsertId();
        audit('create','page',(string)$id,['slug'=>$slug]);
        flash('success','New page created. You can now edit its content.');
        redirect('page-edit.php?id='.$id);
    }
    if($action==='duplicate'){
        $id=(int)($_POST['id']??0);$q=$pdo->prepare('SELECT * FROM pages WHERE id=?');$q->execute([$id]);$src=$q->fetch();
        if(!$src){flash('error','Page not found.');redirect('pages.php');}
        $base=clean_slug($src['slug'].'-copy');$slug=$base;$n=2;
        while(true){$c=$pdo->prepare('SELECT COUNT(*) FROM pages WHERE slug=?');$c->execute([$slug]);if(!(int)$c->fetchColumn())break;$slug=$base.'-'.$n++;}
        $q=$pdo->prepare('INSERT INTO pages(slug,title,meta_title,meta_description,hero_image_path,hero_image_alt,body_html,is_published,updated_at,created_at) VALUES(?,?,?,?,?,?,?,0,NOW(),NOW())');
        $q->execute([$slug,$src['title'].' Copy',$src['meta_title'],$src['meta_description'],$src['hero_image_path']??'',$src['hero_image_alt']??'',$src['body_html']]);
        audit('duplicate','page',(string)$pdo->lastInsertId(),['source'=>$id]);
        flash('success','Page duplicated as a draft.');redirect('pages.php');
    }
    if($action==='delete'){
        $id=(int)($_POST['id']??0);$q=$pdo->prepare('SELECT * FROM pages WHERE id=?');$q->execute([$id]);$page=$q->fetch();
        if(!$page){flash('error','Page not found.');redirect('pages.php');}
        if(in_array($page['slug'],$systemSlugs,true)){flash('error','Core VLC pages cannot be deleted. You can unpublish or edit them.');redirect('pages.php');}
        $url=$page['slug'].'.html';$c=$pdo->prepare('SELECT COUNT(*) FROM nav_items WHERE url=?');$c->execute([$url]);
        if((int)$c->fetchColumn()>0){flash('error','Remove this page from Navigation first, then delete it.');redirect('pages.php');}
        $pdo->prepare('DELETE FROM pages WHERE id=?')->execute([$id]);audit('delete','page',(string)$id,['slug'=>$page['slug']]);
        flash('success','Page deleted.');redirect('pages.php');
    }
}

$rows=$pdo->query('SELECT id,slug,title,is_published,updated_at FROM pages ORDER BY CASE WHEN slug="home" THEN 0 ELSE 1 END,title')->fetchAll();
$adminTitle='Pages';require __DIR__.'/_header.php';
?>
<section class="admin-card"><div class="card-head"><div><h2>Website pages</h2><p>Every page body, SEO title and description can be edited here. Custom pages work automatically at <code>your-slug.html</code>.</p></div></div><div class="table-wrap"><table><thead><tr><th>Page</th><th>Slug / URL</th><th>Status</th><th>Updated</th><th>Actions</th></tr></thead><tbody><?php foreach($rows as $r):?><tr><td><strong><?=h($r['title'])?></strong></td><td><code><?=h($r['slug']==='home'?'index.html':$r['slug'].'.html')?></code></td><td><span class="status <?=$r['is_published']?'published':'draft'?>"><?=$r['is_published']?'Published':'Draft'?></span></td><td><?=h($r['updated_at'])?></td><td><div class="actions"><a class="admin-btn small" href="page-edit.php?id=<?=$r['id']?>">Edit</a><form method="post" class="inline-form"><?=csrf_field()?><input type="hidden" name="action" value="duplicate"><input type="hidden" name="id" value="<?=$r['id']?>"><button class="admin-btn small">Duplicate</button></form><?php if(!in_array($r['slug'],$systemSlugs,true)):?><form method="post" class="inline-form" onsubmit="return confirm('Delete this custom page?')"><?=csrf_field()?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?=$r['id']?>"><button class="admin-btn small danger">Delete</button></form><?php endif;?></div></td></tr><?php endforeach;?></tbody></table></div></section>
<section class="admin-card"><div class="card-head"><div><h2>Add a new page</h2><p>No PHP file is needed. The CMS router will publish the page automatically.</p></div></div><form method="post" class="form-stack"><?=csrf_field()?><input type="hidden" name="action" value="create"><div class="grid-2"><label>Page title<input name="title" required placeholder="Example: Careers"></label><label>URL slug<input name="slug" placeholder="careers"><small class="setting-help">Use lowercase letters, numbers and hyphens. Leave blank to create it from the title.</small></label><label>Starter layout<select name="template"><option value="simple">Simple VLC page</option><option value="blank">Blank page</option></select></label></div><div class="actions"><button class="admin-btn primary">Create Page</button></div></form></section>
<?php require __DIR__.'/_footer.php';
