<?php
require dirname(__DIR__).'/app/bootstrap.php';
Auth::require();
$pdo=Database::connection();

$googleCodes=[
    'English'=>'en','Arabic'=>'ar','French'=>'fr','Spanish'=>'es','German'=>'de','Italian'=>'it',
    'Urdu'=>'ur','Hindi'=>'hi','Punjabi'=>'pa','Bengali'=>'bn','Turkish'=>'tr','Chinese'=>'zh-CN'
];
$legacyCodes=['sp'=>'es','ge'=>'de','pu'=>'pa','be'=>'bn','tu'=>'tr','ch'=>'zh-CN','zh-cn'=>'zh-CN','zh-tw'=>'zh-TW'];
$normaliseCode=function(string $name,string $code) use($googleCodes,$legacyCodes): string {
    foreach($googleCodes as $knownName=>$knownCode){ if(strcasecmp(trim($name),$knownName)===0) return $knownCode; }
    $code=trim(str_replace('_','-',$code));
    $lower=strtolower($code);
    if(isset($legacyCodes[$lower])) return $legacyCodes[$lower];
    if($lower==='zh-cn') return 'zh-CN';
    if($lower==='zh-tw') return 'zh-TW';
    return strtolower($code);
};

if(is_post()){
    require_csrf();
    $id=(int)($_POST['id']??0);
    if(($_POST['action']??'')==='delete'){
        $pdo->prepare('DELETE FROM languages WHERE id=?')->execute([$id]);
    } else {
        $name=trim($_POST['name']??'');
        $code=$normaliseCode($name,(string)($_POST['code']??''));
        if($code==='' || !preg_match('/^[a-z]{2,3}(?:-[A-Za-z]{2,4})?$/',$code)){
            flash('error','Enter a valid Google Translate language code, for example es, de, ur, pa, bn, tr or zh-CN.');
            redirect('languages.php');
        }
        $vals=[$name,$code,(int)($_POST['sort_order']??0),!empty($_POST['is_active'])?1:0];
        if($id){
            $pdo->prepare('UPDATE languages SET name=?,code=?,sort_order=?,is_active=? WHERE id=?')->execute([...$vals,$id]);
        } else {
            $pdo->prepare('INSERT INTO languages(name,code,sort_order,is_active) VALUES(?,?,?,?)')->execute($vals);
        }
    }
    flash('success','Languages updated.');
    redirect('languages.php');
}

$rows=$pdo->query('SELECT * FROM languages ORDER BY sort_order,id')->fetchAll();
$adminTitle='Languages';
require __DIR__.'/_header.php';
?>
<section class="admin-card">
  <h2>Google Translate languages</h2>
  <p class="muted">These language buttons now use Google Translate on the public website. Use real Google language codes. The original installer used incorrect codes for Spanish, German, Punjabi, Bengali, Turkish and Chinese; this updated screen automatically saves the correct codes for the standard VLC languages.</p>
  <div class="table-wrap"><table><thead><tr><th>Language</th><th>Code</th><th>Order</th><th>Status</th><th></th></tr></thead><tbody>
  <?php foreach($rows as $r): $editRow=$r; $editRow['code']=$normaliseCode((string)$r['name'],(string)$r['code']); ?>
    <tr><td><?=h($r['name'])?></td><td><code><?=h($editRow['code'])?></code></td><td><?=$r['sort_order']?></td><td><?=$r['is_active']?'Active':'Hidden'?></td><td><button class="admin-btn small" data-edit-lang='<?=h(json_encode($editRow,JSON_HEX_APOS|JSON_HEX_QUOT))?>'>Edit</button></td></tr>
  <?php endforeach; ?>
  </tbody></table></div>
</section>
<section class="admin-card">
  <h2>Add / edit language</h2>
  <form method="post" class="form-stack" id="langForm"><?=csrf_field()?>
    <input type="hidden" name="id" id="langId">
    <div class="grid-2">
      <label>Name<input name="name" id="langName" required placeholder="Spanish"></label>
      <label>Google language code<input name="code" id="langCode" list="googleLanguageCodes" required placeholder="es"></label>
      <label>Order<input type="number" name="sort_order" id="langOrder" value="10"></label>
      <label class="toggle"><input type="checkbox" name="is_active" id="langActive" checked value="1"><span>Active</span></label>
    </div>
    <datalist id="googleLanguageCodes">
      <?php foreach($googleCodes as $name=>$code): ?><option value="<?=h($code)?>"><?=h($name)?></option><?php endforeach; ?>
    </datalist>
    <p class="muted"><strong>VLC defaults:</strong> English en · Arabic ar · French fr · Spanish es · German de · Italian it · Urdu ur · Hindi hi · Punjabi pa · Bengali bn · Turkish tr · Chinese zh-CN.</p>
    <div class="actions"><button class="admin-btn primary">Save</button><button class="admin-btn danger" name="action" value="delete" onclick="return confirm('Delete language?')">Delete selected</button></div>
  </form>
</section>
<?php require __DIR__.'/_footer.php';
