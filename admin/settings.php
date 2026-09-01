<?php
require dirname(__DIR__).'/app/bootstrap.php';
Auth::require();
$pdo=Database::connection();

if(is_post()){
    require_csrf();
    $action=$_POST['action']??'save';
    if($action==='save'){
        foreach(Settings::rows() as $r){
            $k=$r['setting_key'];
            if($r['field_type']==='checkbox') $v=isset($_POST['setting'][$k])?'1':'0';
            else $v=trim((string)($_POST['setting'][$k]??''));
            if($r['field_type']==='secret'){
                if($v!=='') Settings::setSecret($k,$v);
            } else {
                Settings::set($k,$v);
            }
        }
        if(isset($_FILES['home_feature_video_fallback_file']) && ($_FILES['home_feature_video_fallback_file']['error']??UPLOAD_ERR_NO_FILE)!==UPLOAD_ERR_NO_FILE){
            try{
                $up=Upload::image($_FILES['home_feature_video_fallback_file'],'media');
                Settings::set('home_feature_video_fallback_image',$up['path']);
                if(Database::tableExists('media')){
                    $q=$pdo->prepare('INSERT INTO media(original_name,file_path,mime_type,file_size,alt_text,uploaded_by,created_at) VALUES(?,?,?,?,?,?,NOW())');
                    $q->execute([$up['original_name'],$up['path'],$up['mime'],$up['size'],'Homepage video fallback image',Auth::id()]);
                }
            }catch(Throwable $e){
                flash('error','Fallback image upload failed: '.$e->getMessage());
                redirect('settings.php#homepage-video');
            }
        }
        audit('update','settings');
        flash('success','Website settings saved.');
        redirect('settings.php');
    }
    if($action==='test_smtp'){
        $to=trim($_POST['test_email']??'');
        $res=Mailer::send(['to'=>[$to],'subject'=>'VLC SMTP test','html'=>'<p>Your SMTP settings are working correctly.</p>']);
        flash($res['ok']?'success':'error',$res['ok']?'Test email sent successfully.':'SMTP test failed: '.($res['error']??'Unknown error'));
        redirect('settings.php#smtp');
    }
}

$groups=[];
foreach(Settings::rows() as $r) $groups[$r['group_name']][]=$r;
$adminTitle='Website Settings';
require __DIR__.'/_header.php';
?>
<form method="post" enctype="multipart/form-data" class="form-stack">
    <?=csrf_field()?>
    <input type="hidden" name="action" value="save">
    <?php foreach($groups as $group=>$rows): ?>
        <section class="admin-card settings-group" id="<?=h(strtolower(preg_replace('/[^a-z0-9]+/i','-',$group)))?>">
            <div class="card-head">
                <div>
                    <h2><?=h($group)?></h2>
                    <?php if($group==='Homepage Hero'): ?>
                        <p>Choose the existing image slider, one continuous background video, or one continuous video on the right. Slide text and controls keep working in every mode.</p>
                    <?php endif; ?>
                    <?php if($group==='Homepage Video'): ?>
                        <p>Controls the boxed YouTube video placed inside the middle of the homepage journey. Choose a fallback image that remains visible until the YouTube video actually starts playing.</p>
                    <?php endif; ?>
                    <?php if($group==='Accessibility'): ?>
                        <p>Controls the public Reading Tools button and panel. The reader keeps visitor preferences in their browser.</p>
                    <?php endif; ?>
                    <?php if($group==='Quick Contact Popup'): ?>
                        <p>Controls the header Get in Touch popup. Manage its actual fields from <a href="popup-form.php">Popup Form</a>.</p>
                    <?php endif; ?>
                </div>
            </div>
            <div class="settings-grid">
                <?php foreach($rows as $r): $k=$r['setting_key']; $v=$r['field_type']==='secret'?'':Settings::get($k); ?>
                    <label class="<?=in_array($r['field_type'],['textarea','secret'])?'wide':''?>">
                        <?=h($r['label'])?>
                        <?php if($r['field_type']==='textarea'): ?>
                            <textarea name="setting[<?=h($k)?>]" rows="4"><?=h($v)?></textarea>
                        <?php elseif($r['field_type']==='checkbox'): ?>
                            <span class="toggle"><input type="checkbox" name="setting[<?=h($k)?>]" value="1"<?=Settings::bool($k)?' checked':''?>><span>Enabled</span></span>
                        <?php elseif($r['field_type']==='select_video_fit'): ?>
                            <select name="setting[<?=h($k)?>]"><option value="cover"<?=$v==='cover'?' selected':''?>>Cover</option><option value="contain"<?=$v==='contain'?' selected':''?>>Contain</option><option value="fill"<?=$v==='fill'?' selected':''?>>Fill</option></select>
                        <?php elseif($r['field_type']==='select_video_position'): ?>
                            <select name="setting[<?=h($k)?>]"><option value="center center"<?=$v==='center center'?' selected':''?>>Center Center</option><option value="center top"<?=$v==='center top'?' selected':''?>>Center Top</option><option value="center bottom"<?=$v==='center bottom'?' selected':''?>>Center Bottom</option><option value="left center"<?=$v==='left center'?' selected':''?>>Left Center</option><option value="right center"<?=$v==='right center'?' selected':''?>>Right Center</option></select>
                        <?php elseif($r['field_type']==='select_hero_mode'): ?>
                            <select name="setting[<?=h($k)?>]">
                                <option value="slider"<?=$v==='slider'?' selected':''?>>Current image slider</option>
                                <option value="video_background"<?=$v==='video_background'?' selected':''?>>Video in full background + sliding text</option>
                                <option value="video_side"<?=$v==='video_side'?' selected':''?>>Video on right side + sliding text</option>
                            </select>
                            <small class="setting-help">The video is not tied to individual slides, so it keeps playing while the text changes.</small>
                        <?php else: ?>
                            <input type="<?=in_array($r['field_type'],['email','url','number','color'])?$r['field_type']:($r['field_type']==='secret'?'password':'text')?>" name="setting[<?=h($k)?>]" value="<?=h($v)?>"<?=$r['field_type']==='secret'?' placeholder="Leave blank to keep current password" autocomplete="new-password"':''?><?=$k==='hero_video_overlay'?' min="0" max="80" step="1"':''?>>
                            <?php if($k==='hero_video_url'): ?><small class="setting-help">Use a direct .mp4 URL. The included URL is only a temporary stock/demo video and can be replaced.</small><?php endif; ?>
                            <?php if($k==='hero_video_poster_url'): ?><small class="setting-help">Shown while the video loads or if autoplay is unavailable.</small><?php endif; ?>
                            <?php if($k==='hero_video_overlay'): ?><small class="setting-help">Recommended: 30–45. Only used for full background video mode.</small><?php endif; ?>
                            <?php if($k==='home_feature_video_fallback_image'): ?>
                                <small class="setting-help">Paste an image URL/path, or upload a replacement below. This image is shown before playback and returns if the video cannot start.</small>
                                <input type="file" name="home_feature_video_fallback_file" accept="image/*" style="margin-top:10px">
                                <?php if(trim($v)!==''): ?><div class="mega-image-preview" style="margin-top:12px"><img src="<?=h(media_url($v))?>" alt="Homepage video fallback preview" style="max-height:180px;object-fit:contain"></div><?php endif; ?>
                            <?php endif; ?>
                        <?php endif; ?>
                    </label>
                <?php endforeach; ?>
            </div>
            <?php if($group==='SMTP'): ?>
                <div class="smtp-note"><strong>SMTP test</strong><p>Save your SMTP settings first, then send a test message.</p><div class="inline"><input type="email" name="test_email" form="smtpTest" placeholder="you@example.com"><button class="admin-btn" type="submit" form="smtpTest">Send test email</button></div></div>
            <?php endif; ?>
        </section>
    <?php endforeach; ?>
    <div class="sticky-save"><button class="admin-btn primary">Save Website Settings</button></div>
</form>
<form id="smtpTest" method="post" action="settings.php#smtp"><?=csrf_field()?><input type="hidden" name="action" value="test_smtp"></form>
<?php require __DIR__.'/_footer.php';
