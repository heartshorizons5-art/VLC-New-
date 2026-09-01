<?php
require dirname(__DIR__).'/app/bootstrap.php';
Auth::require();
$pdo=Database::connection();

$chromeFields=[
    'site_name'=>['Virtual Learning College','Header','Site / logo alt name','text',10],
    'logo_path'=>['assets/images/vlc-logo.png','Header','Header logo','text',11],
    'topbar_enabled'=>['1','Header','Show top information bar','checkbox',20],
    'topbar_message'=>['<strong>Partner with Us to Support Every Learner’s Journey</strong> — Flexible virtual education for alternative pathways.','Header','Top bar message','textarea',30],
    'working_hours'=>['Mon - Fri 9am till 4pm','Header','Working hours','text',40],
    'main_phone'=>['0121 716 4247','Header','Main phone','text',50],
    'skip_link_label'=>['Skip to content','Header','Skip link label','text',60],
    'language_label'=>['Language','Header','Language button label','text',70],
    'language_search_placeholder'=>['Search language','Header','Language search placeholder','text',80],
    'accessibility_label'=>['Accessibility','Header','Accessibility button label','text',90],
    'a11y_show_header_button'=>['1','Header','Show accessibility button in header','checkbox',100],
    'quick_contact_enabled'=>['1','Header','Show Get in Touch button','checkbox',110],
    'quick_contact_button_label'=>['Get in Touch','Header','Get in Touch button label','text',120],

    'footer_logo_path'=>['','Footer','Footer logo','text',10],
    'footer_description'=>['','Footer','Footer description','textarea',20],
    'footer_note'=>['','Footer','Footer note','textarea',30],
    'footer_quick_links_heading'=>['Quick Links','Footer','Quick links heading','text',40],
    'footer_company_heading'=>['Company Info','Footer','Company info heading','text',50],
    'footer_contact_heading'=>['Contact Info','Footer','Contact info heading','text',60],
    'footer_company_number_label'=>['Company Number','Footer','Company number label','text',70],
    'footer_charity_number_label'=>['Charity Number','Footer','Charity number label','text',80],
    'footer_working_hours_label'=>['Working Hours','Footer','Working hours label','text',90],
    'footer_reception_label'=>['Main Reception','Footer','Reception phone label','text',100],
    'company_number'=>['','Footer','Company number','text',110],
    'charity_number'=>['','Footer','Charity number','text',120],
    'address'=>['','Footer','Address','textarea',130],
    'contact_email'=>['hello@virtuallearningcollege.org.uk','Footer','Contact email','email',140],
    'show_partner_logos'=>['1','Footer','Show partner logo slider','checkbox',150],
    'copyright_text'=>['© '.date('Y').' virtuallearningcollege.','Footer','Copyright text','text',160],
    'tagline'=>['Learn Anywhere. Succeed Everywhere.','Footer','Footer tagline','text',170],
];

function chrome_upsert_setting(PDO $pdo,string $key,string $value,array $meta): void {
    [$default,$group,$label,$type,$order]=$meta;
    $q=$pdo->prepare('INSERT INTO settings(setting_key,setting_value,group_name,label,field_type,sort_order,updated_at) VALUES(?,?,?,?,?,?,NOW()) ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value),updated_at=NOW()');
    $q->execute([$key,$value,$group,$label,$type,$order]);
}
function chrome_ensure_settings(PDO $pdo,array $fields): void {
    $q=$pdo->prepare('INSERT IGNORE INTO settings(setting_key,setting_value,group_name,label,field_type,sort_order,updated_at) VALUES(?,?,?,?,?,?,NOW())');
    foreach($fields as $key=>$meta){[$default,$group,$label,$type,$order]=$meta;$q->execute([$key,$default,$group,$label,$type,$order]);}
    Settings::clear();
}
function chrome_store_image(PDO $pdo,array $file,string $alt): string {
    $up=Upload::image($file,'media');
    if(Database::tableExists('media')){
        $q=$pdo->prepare('INSERT INTO media(original_name,file_path,mime_type,file_size,alt_text,uploaded_by,created_at) VALUES(?,?,?,?,?,?,NOW())');
        $q->execute([$up['original_name'],$up['path'],$up['mime'],$up['size'],$alt,Auth::id()]);
    }
    return $up['path'];
}

chrome_ensure_settings($pdo,$chromeFields);

$navRows=$pdo->query('SELECT * FROM nav_items ORDER BY parent_id IS NOT NULL,parent_id,sort_order,id')->fetchAll();
$partnerRows=Database::tableExists('partner_logos')?$pdo->query('SELECT * FROM partner_logos ORDER BY sort_order,id')->fetchAll():[];

if(is_post()){
    require_csrf();
    try{
        $posted=$_POST['setting']??[];
        foreach($chromeFields as $key=>$meta){
            $type=$meta[3];
            $value=$type==='checkbox'?(isset($posted[$key])?'1':'0'):(string)($posted[$key]??Settings::get($key,$meta[0]));
            chrome_upsert_setting($pdo,$key,trim($value),$meta);
        }
        if(isset($_FILES['header_logo_file']) && ($_FILES['header_logo_file']['error']??UPLOAD_ERR_NO_FILE)!==UPLOAD_ERR_NO_FILE){
            $path=chrome_store_image($pdo,$_FILES['header_logo_file'],'Header logo');
            chrome_upsert_setting($pdo,'logo_path',$path,$chromeFields['logo_path']);
        }
        if(isset($_FILES['footer_logo_file']) && ($_FILES['footer_logo_file']['error']??UPLOAD_ERR_NO_FILE)!==UPLOAD_ERR_NO_FILE){
            $path=chrome_store_image($pdo,$_FILES['footer_logo_file'],'Footer logo');
            chrome_upsert_setting($pdo,'footer_logo_path',$path,$chromeFields['footer_logo_path']);
        }

        if(isset($_POST['nav']) && is_array($_POST['nav'])){
            $uq=$pdo->prepare('UPDATE nav_items SET label=?,url=?,description=?,sort_order=?,is_active=?,new_tab=? WHERE id=?');
            foreach($_POST['nav'] as $navId=>$row){
                $navId=(int)$navId;
                if($navId<1 || !is_array($row))continue;
                $uq->execute([
                    trim((string)($row['label']??'')),
                    trim((string)($row['url']??'#')),
                    trim((string)($row['description']??'')),
                    (int)($row['sort_order']??10),
                    isset($row['is_active'])?1:0,
                    isset($row['new_tab'])?1:0,
                    $navId
                ]);
            }
        }

        if($partnerRows && isset($_POST['partner']) && is_array($_POST['partner'])){
            $pq=$pdo->prepare('UPDATE partner_logos SET name=?,url=?,sort_order=?,is_active=? WHERE id=?');
            foreach($partnerRows as $logo){
                $lid=(int)$logo['id'];
                $row=$_POST['partner'][$lid]??[];
                if(!is_array($row))$row=[];
                $pq->execute([trim((string)($row['name']??$logo['name'])),trim((string)($row['url']??$logo['url'])),(int)($row['sort_order']??$logo['sort_order']),isset($row['is_active'])?1:0,$lid]);
                $fileKey='partner_logo_'.$lid;
                if(isset($_FILES[$fileKey]) && ($_FILES[$fileKey]['error']??UPLOAD_ERR_NO_FILE)!==UPLOAD_ERR_NO_FILE){
                    $path=chrome_store_image($pdo,$_FILES[$fileKey],trim((string)($row['name']??$logo['name'])));
                    $upq=$pdo->prepare('UPDATE partner_logos SET image_path=? WHERE id=?');$upq->execute([$path,$lid]);
                }
            }
        }
        Settings::clear();
        audit('update','header_footer');
        flash('success','Header and footer updated.');
        redirect('header-footer.php');
    }catch(Throwable $e){
        flash('error',$e->getMessage());
        redirect('header-footer.php');
    }
}

$navRows=$pdo->query('SELECT * FROM nav_items ORDER BY parent_id IS NOT NULL,parent_id,sort_order,id')->fetchAll();
$partnerRows=Database::tableExists('partner_logos')?$pdo->query('SELECT * FROM partner_logos ORDER BY sort_order,id')->fetchAll():[];
$parents=[];foreach($navRows as $r){if(empty($r['parent_id']))$parents[(int)$r['id']]=$r;}
$adminTitle='Header & Footer';
require __DIR__.'/_header.php';
$headerLogo=media_url(Settings::get('logo_path','assets/images/vlc-logo.png'));
$footerLogo=media_url(Settings::get('footer_logo_path',Settings::get('logo_path','assets/images/vlc-logo.png')));
?>
<form method="post" enctype="multipart/form-data" class="form-stack chrome-editor-form">
<?=csrf_field()?>
<section class="admin-card chrome-section">
  <div class="card-head"><div><h2>Header</h2><p>Edit the global header without touching code. Logo uploads save immediately with the form.</p></div><a class="admin-btn" href="navigation.php">Advanced Navigation ↗</a></div>
  <div class="chrome-logo-row">
    <div class="chrome-logo-preview"><img src="<?=h($headerLogo)?>" alt="Header logo preview"></div>
    <label>Replace header logo<input type="file" name="header_logo_file" accept="image/*"><small class="setting-help">Upload only. No image URL is required.</small></label>
  </div>
  <div class="settings-grid">
    <label>Site / logo name<input name="setting[site_name]" value="<?=h(Settings::get('site_name','Virtual Learning College'))?>"></label>
    <label class="switch-row"><input type="checkbox" name="setting[topbar_enabled]" value="1"<?=Settings::bool('topbar_enabled',true)?' checked':''?>> Show top information bar</label>
    <label class="wide">Top bar message<textarea name="setting[topbar_message]" rows="3"><?=h(Settings::get('topbar_message'))?></textarea><small class="setting-help">Basic HTML such as &lt;strong&gt; is allowed because this is an administrator-only field.</small></label>
    <label>Working hours<input name="setting[working_hours]" value="<?=h(Settings::get('working_hours'))?>"></label>
    <label>Main phone<input name="setting[main_phone]" value="<?=h(Settings::get('main_phone'))?>"></label>
    <label>Language button<input name="setting[language_label]" value="<?=h(Settings::get('language_label','Language'))?>"></label>
    <label>Language search placeholder<input name="setting[language_search_placeholder]" value="<?=h(Settings::get('language_search_placeholder','Search language'))?>"></label>
    <label>Accessibility button<input name="setting[accessibility_label]" value="<?=h(Settings::get('accessibility_label','Accessibility'))?>"></label>
    <label class="switch-row"><input type="checkbox" name="setting[a11y_show_header_button]" value="1"<?=Settings::bool('a11y_show_header_button',true)?' checked':''?>> Show accessibility button</label>
    <label>Get in Touch button<input name="setting[quick_contact_button_label]" value="<?=h(Settings::get('quick_contact_button_label','Get in Touch'))?>"></label>
    <label class="switch-row"><input type="checkbox" name="setting[quick_contact_enabled]" value="1"<?=Settings::bool('quick_contact_enabled',true)?' checked':''?>> Show Get in Touch button</label>
    <label>Skip-link label<input name="setting[skip_link_label]" value="<?=h(Settings::get('skip_link_label','Skip to content'))?>"></label>
  </div>
</section>

<section class="admin-card chrome-section">
  <div class="card-head"><div><h2>Header menus</h2><p>Edit every current header and mega-menu item here. Use Navigation/Mega Menus only when you need to add, delete or move items between menus.</p></div><div class="actions"><a class="admin-btn" href="navigation.php">Add / move menu items</a><a class="admin-btn" href="mega-menus.php">Mega Menu design</a></div></div>
  <div class="chrome-nav-list">
  <?php foreach($navRows as $nav): $isChild=!empty($nav['parent_id']); $parentName=$isChild&&isset($parents[(int)$nav['parent_id']])?$parents[(int)$nav['parent_id']]['label']:''; ?>
    <article class="chrome-nav-row<?=$isChild?' is-child':''?>">
      <div class="chrome-nav-title"><strong><?=h($nav['label'])?></strong><?php if($isChild): ?><small>Inside <?=h($parentName)?></small><?php else: ?><small>Main menu</small><?php endif; ?></div>
      <label>Label<input name="nav[<?=$nav['id']?>][label]" value="<?=h($nav['label'])?>"></label>
      <label>Link / URL<input name="nav[<?=$nav['id']?>][url]" value="<?=h($nav['url'])?>"></label>
      <label>Description<input name="nav[<?=$nav['id']?>][description]" value="<?=h($nav['description']??'')?>"></label>
      <label class="small-field">Order<input type="number" name="nav[<?=$nav['id']?>][sort_order]" value="<?=h((string)$nav['sort_order'])?>"></label>
      <label class="switch-row compact"><input type="checkbox" name="nav[<?=$nav['id']?>][is_active]" value="1"<?=$nav['is_active']?' checked':''?>> Active</label>
      <label class="switch-row compact"><input type="checkbox" name="nav[<?=$nav['id']?>][new_tab]" value="1"<?=$nav['new_tab']?' checked':''?>> New tab</label>
    </article>
  <?php endforeach; ?>
  </div>
</section>

<section class="admin-card chrome-section">
  <div class="card-head"><div><h2>Footer</h2><p>Edit footer logo, text, contact information, headings and legal details.</p></div></div>
  <div class="chrome-logo-row">
    <div class="chrome-logo-preview dark"><img src="<?=h($footerLogo)?>" alt="Footer logo preview"></div>
    <label>Replace footer logo<input type="file" name="footer_logo_file" accept="image/*"><small class="setting-help">If no separate footer logo is used, the website can continue using the header logo.</small></label>
  </div>
  <div class="settings-grid">
    <label class="wide">Footer description<textarea name="setting[footer_description]" rows="4"><?=h(Settings::get('footer_description'))?></textarea></label>
    <label class="wide">Footer note<textarea name="setting[footer_note]" rows="3"><?=h(Settings::get('footer_note'))?></textarea></label>
    <label>Quick links heading<input name="setting[footer_quick_links_heading]" value="<?=h(Settings::get('footer_quick_links_heading','Quick Links'))?>"></label>
    <label>Company heading<input name="setting[footer_company_heading]" value="<?=h(Settings::get('footer_company_heading','Company Info'))?>"></label>
    <label>Contact heading<input name="setting[footer_contact_heading]" value="<?=h(Settings::get('footer_contact_heading','Contact Info'))?>"></label>
    <label>Company number label<input name="setting[footer_company_number_label]" value="<?=h(Settings::get('footer_company_number_label','Company Number'))?>"></label>
    <label>Charity number label<input name="setting[footer_charity_number_label]" value="<?=h(Settings::get('footer_charity_number_label','Charity Number'))?>"></label>
    <label>Working hours label<input name="setting[footer_working_hours_label]" value="<?=h(Settings::get('footer_working_hours_label','Working Hours'))?>"></label>
    <label>Reception label<input name="setting[footer_reception_label]" value="<?=h(Settings::get('footer_reception_label','Main Reception'))?>"></label>
    <label>Company number<input name="setting[company_number]" value="<?=h(Settings::get('company_number'))?>"></label>
    <label>Charity number<input name="setting[charity_number]" value="<?=h(Settings::get('charity_number'))?>"></label>
    <label>Contact email<input type="email" name="setting[contact_email]" value="<?=h(Settings::get('contact_email'))?>"></label>
    <label class="wide">Address<textarea name="setting[address]" rows="3"><?=h(Settings::get('address'))?></textarea></label>
    <label>Copyright text<input name="setting[copyright_text]" value="<?=h(Settings::get('copyright_text','© '.date('Y').' virtuallearningcollege.'))?>"></label>
    <label>Footer tagline<input name="setting[tagline]" value="<?=h(Settings::get('tagline'))?>"></label>
    <label class="switch-row"><input type="checkbox" name="setting[show_partner_logos]" value="1"<?=Settings::bool('show_partner_logos',true)?' checked':''?>> Show partner logo slider</label>
  </div>
</section>

<?php if($partnerRows): ?>
<section class="admin-card chrome-section">
  <div class="card-head"><div><h2>Footer partner logos</h2><p>Edit the logos already used in the footer. You can replace each image directly from your computer.</p></div><a class="admin-btn" href="logos.php">Add / delete logos ↗</a></div>
  <div class="chrome-partner-grid">
  <?php foreach($partnerRows as $logo): ?>
    <article class="chrome-partner-card">
      <div class="chrome-partner-preview"><img src="<?=h(media_url($logo['image_path']))?>" alt="<?=h($logo['name'])?>"></div>
      <label>Name<input name="partner[<?=$logo['id']?>][name]" value="<?=h($logo['name'])?>"></label>
      <label>Website link<input name="partner[<?=$logo['id']?>][url]" value="<?=h($logo['url']??'')?>"></label>
      <label>Replace logo<input type="file" name="partner_logo_<?=$logo['id']?>" accept="image/*"></label>
      <div class="chrome-inline-options"><label>Order<input type="number" name="partner[<?=$logo['id']?>][sort_order]" value="<?=h((string)$logo['sort_order'])?>"></label><label class="switch-row compact"><input type="checkbox" name="partner[<?=$logo['id']?>][is_active]" value="1"<?=$logo['is_active']?' checked':''?>> Active</label></div>
    </article>
  <?php endforeach; ?>
  </div>
</section>
<?php endif; ?>

<div class="sticky-save"><button class="admin-btn primary" type="submit">Save Header & Footer</button></div>
</form>
<?php require __DIR__.'/_footer.php';
