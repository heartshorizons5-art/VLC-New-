<?php require dirname(__DIR__).'/app/bootstrap.php';Auth::require();
$pdo=Database::connection();

if(is_post()){
    require_csrf();
    try{
        $up=Upload::media($_FILES['media'],'media');
        $q=$pdo->prepare('INSERT INTO media(original_name,file_path,mime_type,file_size,alt_text,uploaded_by,created_at) VALUES(?,?,?,?,?,?,NOW())');
        $q->execute([
            $up['original_name'],
            $up['path'],
            $up['mime'],
            $up['size'],
            trim($_POST['alt_text']??''),
            Auth::id()
        ]);
        flash('success','Media uploaded successfully.');
    }catch(Throwable $e){
        flash('error',$e->getMessage());
    }
    redirect('media.php');
}

$rows=$pdo->query('SELECT * FROM media ORDER BY id DESC LIMIT 200')->fetchAll();
$adminTitle='Media';
require __DIR__.'/_header.php';
?>
<section class="admin-card">
<form method="post" enctype="multipart/form-data" class="media-upload">
<?=csrf_field()?>
<label>Upload Media
<input type="file" name="media" required>
</label>
<label>Description
<input name="alt_text" placeholder="Optional description">
</label>
<button class="admin-btn primary">Upload Media</button>
</form>
</section>

<section class="media-grid">
<?php foreach($rows as $r): 
$url=base_url($r['file_path']);
$isVideo=str_starts_with($r['mime_type'],'video/');
$isImage=str_starts_with($r['mime_type'],'image/');
?>
<article class="media-card">
<?php if($isImage): ?>
<img src="<?=h($url)?>" alt="">
<?php elseif($isVideo): ?>
<video controls preload="metadata" style="max-width:100%">
<source src="<?=h($url)?>" type="<?=h($r['mime_type'])?>">
</video>
<?php else: ?>
<div class="media-document">📄 <?=h(strtoupper(pathinfo($r['original_name'],PATHINFO_EXTENSION)))?></div>
<?php endif; ?>

<div>
<strong><?=h($r['original_name'])?></strong>
<code><?=h($url)?></code>
<button class="admin-btn small" type="button" data-copy-button>Copy URL</button>
</div>
</article>
<?php endforeach;?>
</section>
<?php require __DIR__.'/_footer.php';