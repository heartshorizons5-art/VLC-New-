<?php
require dirname(__DIR__).'/app/bootstrap.php';
Auth::require();
$pdo=Database::connection();
CmsUpgrade::run();

function popup_resequence(PDO $pdo): void {
    $ids=$pdo->query('SELECT id FROM quick_contact_fields ORDER BY sort_order,id')->fetchAll(PDO::FETCH_COLUMN);
    $u=$pdo->prepare('UPDATE quick_contact_fields SET sort_order=?,updated_at=NOW() WHERE id=?');
    foreach($ids as $i=>$id)$u->execute([($i+1)*10,(int)$id]);
}

if(is_post()){
    require_csrf();
    $action=(string)($_POST['action']??'save');
    try{
        if($action==='delete'){
            $pdo->prepare('DELETE FROM quick_contact_fields WHERE id=?')->execute([(int)($_POST['id']??0)]);
            popup_resequence($pdo);
            flash('success','Popup field deleted.');
            redirect('popup-form.php');
        }
        if($action==='move'){
            $id=(int)($_POST['id']??0);$direction=(string)($_POST['direction']??'up');
            $ids=array_map('intval',$pdo->query('SELECT id FROM quick_contact_fields ORDER BY sort_order,id')->fetchAll(PDO::FETCH_COLUMN));
            $idx=array_search($id,$ids,true);$swap=$direction==='down'?$idx+1:$idx-1;
            if($idx!==false && isset($ids[$swap])){$tmp=$ids[$idx];$ids[$idx]=$ids[$swap];$ids[$swap]=$tmp;$u=$pdo->prepare('UPDATE quick_contact_fields SET sort_order=?,updated_at=NOW() WHERE id=?');foreach($ids as $i=>$fieldId)$u->execute([($i+1)*10,$fieldId]);}
            redirect('popup-form.php');
        }

        $id=(int)($_POST['id']??0);
        $key=strtolower(trim((string)($_POST['field_key']??'')));
        $key=preg_replace('/[^a-z0-9_]+/','_',$key)??'';
        $key=trim($key,'_');
        $label=trim((string)($_POST['label']??''));
        $type=(string)($_POST['field_type']??'text');
        if(!in_array($type,['text','email','tel','number','url','textarea','select'],true))$type='text';
        if($key===''||$label==='')throw new RuntimeException('Field key and label are required.');
        $vals=[$key,$label,$type,trim((string)($_POST['placeholder']??'')),trim((string)($_POST['options_text']??'')),!empty($_POST['is_required'])?1:0,!empty($_POST['is_active'])?1:0,(int)($_POST['sort_order']??10)];
        if($id){
            $q=$pdo->prepare('UPDATE quick_contact_fields SET field_key=?,label=?,field_type=?,placeholder=?,options_text=?,is_required=?,is_active=?,sort_order=?,updated_at=NOW() WHERE id=?');
            $q->execute([...$vals,$id]);
        }else{
            $q=$pdo->prepare('INSERT INTO quick_contact_fields(field_key,label,field_type,placeholder,options_text,is_required,is_active,sort_order,created_at,updated_at) VALUES(?,?,?,?,?,?,?,?,NOW(),NOW())');
            $q->execute($vals);
        }
        popup_resequence($pdo);
        flash('success','Popup field saved.');
        redirect('popup-form.php');
    }catch(Throwable $e){flash('error',$e->getMessage());redirect('popup-form.php');}
}

$fields=$pdo->query('SELECT * FROM quick_contact_fields ORDER BY sort_order,id')->fetchAll();
$adminTitle='Get in Touch Popup';require __DIR__.'/_header.php';
?>
<section class="admin-card">
  <div class="card-head"><div><h2>Popup form builder</h2><p>The header <strong>Get in Touch</strong> button opens this form. Add, edit, remove, enable, disable and reorder fields here. Popup title, introduction, button label and success message are under <a href="settings.php#quick-contact-popup">Website Settings → Quick Contact Popup</a>.</p></div></div>
  <div class="admin-table-wrap"><table class="admin-table"><thead><tr><th>Order</th><th>Field</th><th>Type</th><th>Required</th><th>Status</th><th>Actions</th></tr></thead><tbody>
  <?php foreach($fields as $field): ?>
    <tr><td><?=h($field['sort_order'])?></td><td><strong><?=h($field['label'])?></strong><br><small><?=h($field['field_key'])?></small></td><td><?=h($field['field_type'])?></td><td><?=$field['is_required']?'Yes':'No'?></td><td><?=$field['is_active']?'Active':'Hidden'?></td><td><div class="inline-actions">
      <button type="button" class="admin-btn small" data-edit-popup='<?=h(json_encode($field,JSON_HEX_APOS|JSON_HEX_QUOT))?>'>Edit</button>
      <form method="post"><?=csrf_field()?><input type="hidden" name="action" value="move"><input type="hidden" name="id" value="<?=$field['id']?>"><input type="hidden" name="direction" value="up"><button class="admin-btn small" title="Move up">↑</button></form>
      <form method="post"><?=csrf_field()?><input type="hidden" name="action" value="move"><input type="hidden" name="id" value="<?=$field['id']?>"><input type="hidden" name="direction" value="down"><button class="admin-btn small" title="Move down">↓</button></form>
      <form method="post" onsubmit="return confirm('Delete this popup field?')"><?=csrf_field()?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?=$field['id']?>"><button class="admin-btn small danger">Delete</button></form>
    </div></td></tr>
  <?php endforeach; ?>
  </tbody></table></div>
</section>
<section class="admin-card" id="popupFieldEditor">
  <div class="card-head"><div><h2>Add or edit a field</h2><p>For a Select field, put one option per line. Field key is the internal name stored with submissions.</p></div></div>
  <form method="post" class="form-stack" id="popupFieldForm">
    <?=csrf_field()?><input type="hidden" name="action" value="save"><input type="hidden" name="id" id="popupFieldId" value="">
    <div class="settings-grid">
      <label>Label<input type="text" name="label" id="popupFieldLabel" required placeholder="e.g. Student name"></label>
      <label>Field key<input type="text" name="field_key" id="popupFieldKey" required placeholder="e.g. student_name"></label>
      <label>Type<select name="field_type" id="popupFieldType"><option value="text">Text</option><option value="email">Email</option><option value="tel">Phone</option><option value="number">Number</option><option value="url">URL</option><option value="textarea">Textarea</option><option value="select">Select</option></select></label>
      <label>Placeholder<input type="text" name="placeholder" id="popupFieldPlaceholder"></label>
      <label class="wide">Select options — one per line<textarea name="options_text" id="popupFieldOptions" rows="5"></textarea></label>
      <label>Sort order<input type="number" name="sort_order" id="popupFieldOrder" value="10"></label>
      <label><span class="toggle"><input type="checkbox" name="is_required" id="popupFieldRequired" value="1"><span>Required field</span></span></label>
      <label><span class="toggle"><input type="checkbox" name="is_active" id="popupFieldActive" value="1" checked><span>Active</span></span></label>
    </div>
    <div class="inline-actions"><button class="admin-btn primary" type="submit">Save Field</button><button class="admin-btn" type="button" data-popup-clear>Clear / New Field</button></div>
  </form>
</section>
<script>
document.addEventListener('click',e=>{
 const b=e.target.closest('[data-edit-popup]');
 if(b){const d=JSON.parse(b.dataset.editPopup);popupFieldId.value=d.id||'';popupFieldLabel.value=d.label||'';popupFieldKey.value=d.field_key||'';popupFieldType.value=d.field_type||'text';popupFieldPlaceholder.value=d.placeholder||'';popupFieldOptions.value=d.options_text||'';popupFieldOrder.value=d.sort_order||10;popupFieldRequired.checked=+d.is_required===1;popupFieldActive.checked=+d.is_active===1;popupFieldEditor.scrollIntoView({behavior:'smooth'});}
 if(e.target.closest('[data-popup-clear]')){popupFieldForm.reset();popupFieldId.value='';popupFieldOrder.value='10';popupFieldActive.checked=true;popupFieldLabel.focus();}
});
</script>
<?php require __DIR__.'/_footer.php';
