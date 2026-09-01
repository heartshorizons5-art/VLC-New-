<?php
function page_row(string $slug): ?array {
    $stmt=Database::connection()->prepare('SELECT * FROM pages WHERE slug=? LIMIT 1');
    $stmt->execute([$slug]);
    return $stmt->fetch() ?: null;
}

function tokenized_content(string $html): string {
    $tokens=[
        '{{site_name}}'=>Settings::get('site_name','Virtual Learning College'),
        '{{tagline}}'=>Settings::get('tagline','Learn Anywhere. Succeed Everywhere.'),
        '{{main_phone}}'=>Settings::get('main_phone','0121 716 4247'),
        '{{mobile_phone}}'=>Settings::get('mobile_phone','07848 288 111'),
        '{{contact_email}}'=>Settings::get('contact_email','hello@virtuallearningcollege.org.uk'),
        '{{working_hours}}'=>Settings::get('working_hours','Mon - Fri 9am till 4pm'),
        '{{company_number}}'=>Settings::get('company_number','CE039845'),
        '{{charity_number}}'=>Settings::get('charity_number','1213091'),
        '{{address}}'=>Settings::get('address','Virtual Learning College Office 1, Izabella House 24–26 Regent Place City Centre, Birmingham, B1 3NJ'),
        '{{address_short_html}}'=>nl2br(h(Settings::get('address_short','Office 1, Izabella House\n24–26 Regent Place, B1 3NJ'))),
        '{{portal_url}}'=>Settings::get('portal_url','https://portal.virtuallearningcollege.org.uk'),
        '{{prospectus_url}}'=>Settings::get('prospectus_url','#'),
        '{{booklet_url}}'=>Settings::get('booklet_url','#'),
        '{{maps_url}}'=>Settings::get('maps_url','#'),
        '{{base_url}}'=>base_url(),
    ];
    return strtr($html,$tokens);
}

function home_hero_mode(): string {
    $mode = Settings::get('hero_mode', 'slider');
    return in_array($mode, ['slider','video_background','video_side'], true) ? $mode : 'slider';
}

function home_hero_video_markup(string $variant): string {
    $url = trim(Settings::get('hero_video_url', ''));
    $mobile = trim(Settings::get('hero_mobile_video_url', ''));
    if ($url === '' && $mobile === '') return '';
    $poster = trim(Settings::get('hero_video_poster_url', ''));
    $overlay = max(0, min(80, (int)Settings::get('hero_video_overlay', '38'))) / 100;
    $fit = in_array(Settings::get('hero_video_fit','cover'), ['cover','contain','fill'], true) ? Settings::get('hero_video_fit','cover') : 'cover';
    $position = trim(Settings::get('hero_video_position','center center'));
    $posterAttr = $poster !== '' ? ' poster="'.h(media_url($poster)).'"' : '';
    $class = $variant === 'background' ? 'hero-video-background' : 'hero-video-side-media';
    $style = ' style="--hero-video-fit:'.h($fit).';--hero-video-position:'.h($position).';'.($variant === 'background' ? '--hero-video-overlay-opacity:'.number_format($overlay,2,'.','') : '').'"';
    return '<div class="'.$class.'" aria-hidden="true"'.$style.'>'
        .'<video autoplay muted loop playsinline preload="metadata"'.$posterAttr.'>'
        .($mobile !== '' ? '<source media="(max-width:700px)" src="'.h(media_url($mobile)).'" type="video/mp4">' : '')
        .'<source src="'.h(media_url($url)).'" type="video/mp4">'
        .'</video>'
        .($variant === 'background' ? '<span class="hero-video-overlay"></span>' : '<span class="hero-video-side-shade"></span>')
        .'</div>';
}

function apply_home_hero_mode(string $html): string {
    $mode = home_hero_mode();
    if ($mode === 'slider') return $html;
    if ($mode === 'video_background') {
        $media = home_hero_video_markup('background');
        if ($media === '') return $html;
        return preg_replace('/<section class="home-hero">/','<section class="home-hero hero-mode-video-bg">'.$media,$html,1) ?? $html;
    }
    $media = home_hero_video_markup('side');
    if ($media === '') return $html;
    $html = preg_replace('/<section class="home-hero">/', '<section class="home-hero hero-mode-video-side">', $html, 1) ?? $html;
    return preg_replace('/<div class="container hero-slider">/','<div class="container hero-slider">'.$media,$html,1) ?? $html;
}

function youtube_video_id(string $url): string {
    $url=trim($url);
    if($url==='') return '';
    $id='';
    $host=strtolower((string)(parse_url($url,PHP_URL_HOST)??''));
    $path=trim((string)(parse_url($url,PHP_URL_PATH)??''),'/');
    if(str_contains($host,'youtu.be')) $id=explode('/',$path)[0]??'';
    elseif(str_contains($host,'youtube.com')){
        if(str_starts_with($path,'embed/')) $id=explode('/',$path)[1]??'';
        elseif(str_starts_with($path,'shorts/')) $id=explode('/',$path)[1]??'';
        else { parse_str((string)(parse_url($url,PHP_URL_QUERY)??''),$q); $id=(string)($q['v']??''); }
    }
    return preg_replace('/[^a-zA-Z0-9_-]/','',$id)??'';
}

function youtube_embed_url(string $url): string {
    $id=youtube_video_id($url);
    return $id==='' ? '' : 'https://www.youtube-nocookie.com/embed/'.$id.'?rel=0&modestbranding=1&playsinline=1&enablejsapi=1';
}

function home_feature_video_markup(): string {
    if(!Settings::bool('home_feature_video_enabled',true)) return '';
    $videoUrl=Settings::get('home_feature_video_url','https://www.youtube.com/watch?v=zW4ThCp7Djw');
    $videoId=youtube_video_id($videoUrl);
    if($videoId==='') return '';
    $title=Settings::get('home_feature_video_title','Virtual Learning College video');
    $fallback=trim(Settings::get('home_feature_video_fallback_image',''));
    $youtubePoster='https://i.ytimg.com/vi/'.$videoId.'/hqdefault.jpg';
    if($fallback==='') $fallback=$youtubePoster;
    $posterUrl=media_url($fallback);
    return '<section class="home-feature-video" aria-label="'.h($title).'">'
        .'<div class="container"><div class="home-feature-video-frame" data-home-video data-video-id="'.h($videoId).'">'
        .'<img class="home-feature-video-poster" src="'.h($posterUrl).'" data-youtube-poster="'.h($youtubePoster).'" alt="'.h($title).'" loading="lazy">'
        .'<div class="home-feature-video-player" data-home-video-player aria-label="'.h($title).'"></div>'
        .'<button class="home-feature-video-play" type="button" data-home-video-play aria-label="Play '.h($title).'"><span aria-hidden="true">▶</span><strong>Play video</strong></button>'
        .'<div class="home-feature-video-status" data-home-video-status aria-live="polite"></div>'
        .'</div></div></section>';
}

function apply_home_feature_video(string $html): string {
    $insert=home_feature_video_markup();
    if($insert==='' || str_contains($html,'home-feature-video')) return $html;

    // Keep the video inside the homepage journey rather than directly below the hero slider.
    // Preferred position: after the Exam Centre strip and immediately before Alternative Provision.
    $anchors=[
        '<section class="section bg-soft referral-overview-section',
        '<section class="section why-section',
        '<section class="section students-section',
    ];
    foreach($anchors as $anchor){
        $pos=stripos($html,$anchor);
        if($pos!==false) return substr($html,0,$pos).$insert."\n".substr($html,$pos);
    }

    // Safe fallback for customised homepages: place it before the last third of content, never after the hero.
    $mission=stripos($html,'<section class="section mission-section');
    if($mission!==false){
        $missionEnd=stripos($html,'</section>',$mission);
        if($missionEnd!==false){
            $missionEnd+=strlen('</section>');
            return substr($html,0,$missionEnd)."\n".$insert.substr($html,$missionEnd);
        }
    }
    return $html.$insert;
}

function first_content_image(string $html): string {
    if(preg_match('/<img\b[^>]*\bsrc=("|\')([^"\']+)\1/i',$html,$m)) return trim($m[2]);
    return '';
}

function enhance_inner_page_hero(string $html,array $page): string {
    if(str_contains($html,'page-hero-media')) return $html;
    if(!preg_match('/<section\b[^>]*class=("|\')[^"\']*\bpage-hero\b[^"\']*\1[^>]*>/i',$html,$m,PREG_OFFSET_CAPTURE)) return $html;
    $start=(int)$m[0][1];
    $end=stripos($html,'</section>',$start);
    if($end===false) return $html;
    $image=trim((string)($page['hero_image_path']??''));
    if($image==='') $image=first_content_image($html);
    if($image==='') $image='assets/images/online-learning-collage.jpg';
    $alt=trim((string)($page['hero_image_alt']??''));
    if($alt==='') $alt=(string)($page['title']??Settings::get('site_name','Virtual Learning College'));
    $media='<div class="page-hero-media"><img src="'.h(media_url($image)).'" alt="'.h($alt).'" loading="eager" fetchpriority="high"></div>';
    return substr($html,0,$end).$media.substr($html,$end);
}

function nav_items(): array {
    $rows=Database::connection()->query('SELECT * FROM nav_items WHERE is_active=1 ORDER BY parent_id IS NOT NULL, sort_order, id')->fetchAll();
    $tree=[];
    foreach($rows as $r){ if(empty($r['parent_id'])){$r['children']=[];$tree[$r['id']]=$r;} }
    foreach($rows as $r){ if(!empty($r['parent_id'])&&isset($tree[$r['parent_id']]))$tree[$r['parent_id']]['children'][]=$r; }
    return array_values($tree);
}

function current_active_for_url(string $url,string $slug): bool {
    $u=strtolower($url);
    if($slug==='home') return in_array($u,['index.html','index.php','/',''],true);
    return str_contains($u,strtolower($slug));
}

function google_translate_language_code(string $code, string $name=''): string {
    $byName=[
        'english'=>'en','arabic'=>'ar','french'=>'fr','spanish'=>'es','german'=>'de','italian'=>'it',
        'urdu'=>'ur','hindi'=>'hi','punjabi'=>'pa','bengali'=>'bn','turkish'=>'tr','chinese'=>'zh-CN',
        'simplified chinese'=>'zh-CN','chinese (simplified)'=>'zh-CN','traditional chinese'=>'zh-TW','chinese (traditional)'=>'zh-TW'
    ];
    $nameKey=strtolower(trim($name));
    if(isset($byName[$nameKey])) return $byName[$nameKey];
    $raw=trim(str_replace('_','-',$code));
    $lower=strtolower($raw);
    $legacy=['sp'=>'es','ge'=>'de','pu'=>'pa','be'=>'bn','tu'=>'tr','ch'=>'zh-CN','zh-cn'=>'zh-CN','zh-tw'=>'zh-TW'];
    if(isset($legacy[$lower])) return $legacy[$lower];
    if(preg_match('/^[a-z]{2,3}(?:-[a-z]{2,4})?$/i',$raw)){
        if(strtolower($raw)==='zh-cn') return 'zh-CN';
        if(strtolower($raw)==='zh-tw') return 'zh-TW';
        return strtolower($raw);
    }
    return '';
}

function google_translate_active_codes(): array {
    $rows=Database::connection()->query('SELECT name,code FROM languages WHERE is_active=1 ORDER BY sort_order,id')->fetchAll();
    $codes=['en'];
    foreach($rows as $row){
        $code=google_translate_language_code((string)$row['code'],(string)$row['name']);
        if($code!=='' && !in_array($code,$codes,true)) $codes[]=$code;
    }
    return $codes;
}

function mega_menu_config(int $parentId): array
{
    $fallback = [
        'title'=>Settings::get('mega_menu_title','Discover VLC'),
        'description'=>Settings::get('mega_menu_text','Explore our mission, values, support and curriculum pathways.'),
        'image_path'=>Settings::get('mega_menu_image','assets/images/online-learning-collage.jpg'),
        'image_alt'=>Settings::get('mega_menu_image_alt',Settings::get('site_name','Virtual Learning College')),
        'is_enabled'=>1,
    ];
    if (!Database::tableExists('mega_menus')) return $fallback;
    $stmt=Database::connection()->prepare('SELECT * FROM mega_menus WHERE parent_nav_id=? LIMIT 1');
    $stmt->execute([$parentId]);
    $row=$stmt->fetch();
    if(!$row) return $fallback;
    return [
        'title'=>$row['title'] !== '' ? $row['title'] : $fallback['title'],
        'description'=>$row['description'] !== '' ? $row['description'] : $fallback['description'],
        'image_path'=>$row['image_path'] !== '' ? $row['image_path'] : $fallback['image_path'],
        'image_alt'=>$row['image_alt'] !== '' ? $row['image_alt'] : $fallback['image_alt'],
        'is_enabled'=>(int)$row['is_enabled'],
    ];
}


function partner_directory_markup(): string
{
    $logos=Database::connection()->query('SELECT * FROM partner_logos WHERE is_active=1 ORDER BY sort_order,id')->fetchAll();
    if(!$logos) return '<div class="partner-directory-empty">Partner logos can be added from Admin → Partner Logos.</div>';
    $out='<div class="partner-directory-grid">';
    foreach($logos as $logo){
        $name=h((string)$logo['name']);
        $img='<img src="'.h(media_url((string)$logo['image_path'])).'" alt="'.$name.'" loading="lazy">';
        $inner=$img.'<strong>'.$name.'</strong>';
        if(trim((string)$logo['url'])!=='') $inner='<a href="'.h((string)$logo['url']).'" target="_blank" rel="noopener">'.$inner.'<span>Visit website ↗</span></a>';
        else $inner='<div class="partner-directory-static">'.$inner.'</div>';
        $out.='<article class="partner-directory-card">'.$inner.'</article>';
    }
    return $out.'</div>';
}

function quick_contact_fields(): array
{
    $fallback=[
        ['field_key'=>'name','label'=>'Name','field_type'=>'text','placeholder'=>'Your name','options_text'=>'','is_required'=>1,'is_active'=>1,'sort_order'=>10],
        ['field_key'=>'email','label'=>'Email','field_type'=>'email','placeholder'=>'you@example.com','options_text'=>'','is_required'=>1,'is_active'=>1,'sort_order'=>20],
        ['field_key'=>'phone','label'=>'Phone','field_type'=>'tel','placeholder'=>'Your phone number','options_text'=>'','is_required'=>1,'is_active'=>1,'sort_order'=>30],
        ['field_key'=>'message','label'=>'Short message','field_type'=>'textarea','placeholder'=>'How can we help?','options_text'=>'','is_required'=>1,'is_active'=>1,'sort_order'=>40],
    ];
    if(!Database::tableExists('quick_contact_fields')) return $fallback;
    try {
        $rows=Database::connection()->query('SELECT * FROM quick_contact_fields WHERE is_active=1 ORDER BY sort_order,id')->fetchAll();
        return $rows ?: $fallback;
    } catch (Throwable $e) {
        error_log('VLC quick contact render warning: '.$e->getMessage());
        return $fallback;
    }
}

function render_quick_contact_modal(): void
{
    if(!Settings::bool('quick_contact_enabled',true)) return;
    $fields=quick_contact_fields();
    if(!$fields) return;
    ?>
<div class="quick-contact-modal" id="quickContactModal" aria-hidden="true">
  <div class="quick-contact-card" role="dialog" aria-modal="true" aria-labelledby="quickContactTitle">
    <button class="quick-contact-close" type="button" data-close-quick-contact aria-label="Close contact form">×</button>
    <span class="eyebrow">Quick Enquiry</span>
    <h2 id="quickContactTitle"><?=h(Settings::get('quick_contact_title','Get in Touch'))?></h2>
    <p><?=h(Settings::get('quick_contact_intro','Send us your details and a short message. Our team will get back to you as soon as possible.'))?></p>
    <form class="quick-contact-form" data-quick-contact-form action="<?=h(base_url('api/contact.php'))?>" method="post" novalidate>
      <?=csrf_field()?>
      <input type="hidden" name="form_mode" value="quick_contact">
      <input type="text" name="website" value="" tabindex="-1" autocomplete="off" class="sr-only" aria-hidden="true">
      <div class="quick-contact-fields">
      <?php foreach($fields as $field):
        $key=preg_replace('/[^a-zA-Z0-9_]/','',(string)$field['field_key']);
        $type=(string)$field['field_type'];
        $required=(int)$field['is_required']===1;
      ?>
        <label class="quick-field<?=$type==='textarea'?' quick-field-full':''?>">
          <span><?=h($field['label'])?><?=$required?' <b aria-hidden="true">*</b>':''?></span>
          <?php if($type==='textarea'): ?>
            <textarea name="field[<?=h($key)?>]" placeholder="<?=h($field['placeholder'])?>"<?=$required?' required':''?>></textarea>
          <?php elseif($type==='select'): ?>
            <select name="field[<?=h($key)?>]"<?=$required?' required':''?>><option value="">Select…</option><?php foreach(array_filter(array_map('trim',preg_split('/\r?\n/',(string)$field['options_text']))) as $option): ?><option value="<?=h($option)?>"><?=h($option)?></option><?php endforeach; ?></select>
          <?php else: ?>
            <input type="<?=in_array($type,['email','tel','number','url'],true)?h($type):'text'?>" name="field[<?=h($key)?>]" placeholder="<?=h($field['placeholder'])?>"<?=$required?' required':''?>>
          <?php endif; ?>
          <small class="quick-field-error" aria-live="polite"></small>
        </label>
      <?php endforeach; ?>
      </div>
      <div class="quick-contact-message" aria-live="polite"></div>
      <button class="btn btn-primary quick-contact-submit" type="submit"><?=h(Settings::get('quick_contact_submit_label','Send Message'))?></button>
    </form>
  </div>
</div>
<?php
}

function render_header_markup(string $slug, array $page): void {
    $logo=media_url(Settings::get('logo_path','assets/images/vlc-logo.png'));
    $theme=Settings::get('primary_color','#244475');
    $meta=$page['meta_description']?:Settings::get('default_meta_description','Flexible, inclusive and high-quality online education from Virtual Learning College.');
    $title=$page['meta_title']?:$page['title'].' | '.Settings::get('site_name','Virtual Learning College');
    $home=$slug==='home';
    $langs=Database::connection()->query('SELECT * FROM languages WHERE is_active=1 ORDER BY sort_order,id')->fetchAll();
    $bodyClasses=[$home?'home-page':'inner-page'];
    $bodyClasses=apply_filters('vlc_body_classes',$bodyClasses,$slug,$page);
    if(!is_array($bodyClasses)) $bodyClasses=[$home?'home-page':'inner-page'];
    ?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="theme-color" content="<?=h($theme)?>"><title><?=h($title)?></title><meta name="description" content="<?=h($meta)?>">
<?php if(Settings::get('favicon_path')!==''): ?><link rel="icon" href="<?=h(media_url(Settings::get('favicon_path')))?>"><?php endif; ?>
<link rel="stylesheet" href="<?=h(versioned_asset_url('assets/css/style.css'))?>">
<?php if(Settings::bool('a11y_enabled',true)): ?>
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Andika:ital,wght@0,400;0,700;1,400&family=Atkinson+Hyperlegible:wght@400;700&family=Lexend:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/gh/antijingoist/open-dyslexic/open-dyslexic-regular.css">
<?php endif; ?>
<style>:root{--primary:<?=h(Settings::get('primary_color','#244475'))?>;--secondary:<?=h(Settings::get('secondary_color','#0C84B2'))?>;--green:<?=h(Settings::get('accent_color','#3A9321'))?>}</style>
<?=Settings::get('custom_head_html')?><?php do_action('vlc_head',$slug,$page); ?>
</head><body class="<?=h(implode(' ',array_filter(array_map('strval',$bodyClasses))))?>"><a class="skip-link" href="#mainContent"><?=h(Settings::get('skip_link_label','Skip to content'))?></a>
<?php do_action('vlc_before_header',$slug,$page); ?>
<header class="site-header<?=$home?'':' inner'?>"><?php if(Settings::bool('topbar_enabled',true)): ?><div class="topbar"><div class="container topbar-inner"><div><?=Settings::get('topbar_message','<strong>Partner with Us to Support Every Learner’s Journey</strong> — Flexible virtual education for alternative pathways.')?></div><div class="topbar-right"><span><?=h(Settings::get('working_hours'))?></span><a href="tel:<?=h(preg_replace('/\D+/','',Settings::get('main_phone')))?>"><?=h(Settings::get('main_phone'))?></a></div></div></div><?php endif; ?>
<div class="container navbar"><a class="brand" href="<?=h(base_url('index.html'))?>" aria-label="<?=h(Settings::get('site_name'))?> home"><img class="brand-logo" src="<?=h($logo)?>" alt="<?=h(Settings::get('site_name'))?>"></a>
<ul class="nav-links" id="mainNav"><?php foreach(nav_items() as $item): $active=current_active_for_url($item['url'],$slug)||array_filter($item['children'],fn($c)=>current_active_for_url($c['url'],$slug)); $mega=$item['children']?mega_menu_config((int)$item['id']):null; $hasMega=(bool)($item['children'] && ($mega['is_enabled']??1)); ?>
<li class="<?=$hasMega?'has-sub mega-parent':''?>"><a class="<?=$active?'active':''?>" href="<?=h($item['url'])?>"<?=$item['new_tab']?' target="_blank" rel="noopener"':''?>><?=h($item['label'])?><?php if($hasMega): ?> <span class="nav-caret" aria-hidden="true"></span><?php endif; ?></a>
<?php if($hasMega): ?><div class="mega-menu"><div class="mega-menu-panel"><div class="mega-menu-media"><img src="<?=h(media_url($mega['image_path']))?>" alt="<?=h($mega['image_alt'])?>"><div class="mega-media-copy"><strong><?=h($mega['title'])?></strong><span><?=h($mega['description'])?></span></div></div><div class="mega-menu-links"><?php foreach($item['children'] as $child): ?><a href="<?=h($child['url'])?>"<?=$child['new_tab']?' target="_blank" rel="noopener"':''?>><strong><?=h($child['label'])?></strong><small><?=h($child['description'])?></small></a><?php endforeach; ?></div></div></div><?php endif; ?></li><?php endforeach; ?></ul>
<div class="nav-actions"><div class="language-switcher notranslate" translate="no"><button class="lang-toggle" type="button" aria-expanded="false" aria-controls="languageDropdown"><span class="lang-current"><?=h(Settings::get('language_label','Language'))?></span><span class="nav-caret small" aria-hidden="true"></span></button><div class="language-dropdown" id="languageDropdown"><label class="sr-only" for="languageSearch"><?=h(Settings::get('language_search_placeholder','Search language'))?></label><input id="languageSearch" class="language-search" type="search" placeholder="<?=h(Settings::get('language_search_placeholder','Search language'))?>" autocomplete="off"><div class="language-list"><?php foreach($langs as $i=>$l): $googleCode=google_translate_language_code((string)$l['code'],(string)$l['name']); ?><button type="button" class="language-option<?=$i===0?' is-active':''?>" data-lang="<?=h($l['name'])?>" data-lang-code="<?=h($googleCode)?>"<?=$googleCode===''?' disabled title="Enter a valid Google Translate code in Admin > Languages"':''?>><?=h($l['name'])?></button><?php endforeach; ?></div><div class="language-status" data-translate-status aria-live="polite"></div><div class="language-powered">Powered by Google Translate</div></div></div>
<?php if(Settings::bool('a11y_enabled',true) && Settings::bool('a11y_show_header_button',true)): ?><button class="a11y-header-btn" type="button" data-open-a11y aria-controls="accessibilityPanel"><?=h(Settings::get('accessibility_label','Accessibility'))?></button><?php endif; ?><?php if(Settings::bool('quick_contact_enabled',true)): ?><button class="btn btn-light nav-login" type="button" data-open-quick-contact><?=h(Settings::get('quick_contact_button_label','Get in Touch'))?></button><?php endif; ?><button class="menu-toggle" type="button" aria-label="Open menu" aria-controls="mainNav" aria-expanded="false">☰</button></div></div></header>
<?php do_action('vlc_after_header',$slug,$page); }

function render_accessibility_toolkit(): void
{
    if(!Settings::bool('a11y_enabled',true)) return;
    ?>
<div class="a11y-shell">
  <button class="accessibility-fab" type="button" data-open-a11y aria-controls="accessibilityPanel"><span aria-hidden="true">Aa</span> <?=h(Settings::get('a11y_floating_label','Reading tools'))?></button>
  <aside class="accessibility-panel accessibility-panel-pro" id="accessibilityPanel" aria-hidden="true">
    <div class="a11y-head"><div><strong><?=h(Settings::get('a11y_title','Reading & accessibility tools'))?></strong><p><?=h(Settings::get('a11y_intro','Adjust fonts, spacing, colour tint, line focus and read-aloud to suit your reading preference.'))?></p></div><button class="a11y-close" type="button" aria-label="Close accessibility tools">×</button></div>

    <section class="a11y-section"><h4>Quick display</h4><div class="a11y-grid">
      <button type="button" class="a11y-chip" data-a11y-toggle="theme-dark">Dark mode</button>
      <button type="button" class="a11y-chip" data-a11y-toggle="theme-high-contrast">High contrast</button>
      <button type="button" class="a11y-chip" data-a11y-toggle="links-underlined">Underline links</button>
      <button type="button" class="a11y-chip" data-a11y-toggle="reduce-motion">Reduce motion</button>
      <button type="button" class="a11y-chip" data-a11y-toggle="reading-guide">Reading ruler</button>
      <button type="button" class="a11y-chip" data-reader-toggle="line-focus">Line focus</button>
      <button type="button" class="a11y-chip" data-reader-mode="bionic">Bionic reading</button>
      <button type="button" class="a11y-chip" data-reader-mode="syllables">Syllable colours</button>
    </div></section>

    <section class="a11y-section"><h4>Reading font</h4><label class="a11y-field"><span>Choose font</span><select data-reader-font>
      <option value="system">Website font</option><option value="opendyslexic">OpenDyslexic</option><option value="lexend">Lexend</option><option value="atkinson">Atkinson Hyperlegible</option><option value="andika">Andika</option><option value="reader">Verdana reader</option>
    </select></label></section>

    <section class="a11y-section"><h4>Spacing & width</h4>
      <label class="a11y-range-row"><span class="a11y-range-label">Line height</span><input type="range" min="1.2" max="2.3" step="0.05" value="1.55" data-reader-range="line-height"><output data-reader-output="line-height">1.55</output></label>
      <label class="a11y-range-row"><span class="a11y-range-label">Letter spacing</span><input type="range" min="0" max="0.12" step="0.005" value="0" data-reader-range="letter-spacing"><output data-reader-output="letter-spacing">0</output></label>
      <label class="a11y-range-row"><span class="a11y-range-label">Word spacing</span><input type="range" min="0" max="0.4" step="0.02" value="0" data-reader-range="word-spacing"><output data-reader-output="word-spacing">0</output></label>
      <label class="a11y-range-row"><span class="a11y-range-label">Reading width</span><input type="range" min="680" max="1500" step="20" value="1350" data-reader-range="content-width"><output data-reader-output="content-width">1350px</output></label>
    </section>

    <section class="a11y-section"><h4>Colour overlay</h4><div class="overlay-swatches">
      <button type="button" data-reader-overlay="none">None</button><button type="button" data-reader-overlay="#fff2a8" aria-label="Yellow overlay" style="--swatch:#fff2a8"></button><button type="button" data-reader-overlay="#cfe8ff" aria-label="Blue overlay" style="--swatch:#cfe8ff"></button><button type="button" data-reader-overlay="#d8f2d2" aria-label="Green overlay" style="--swatch:#d8f2d2"></button><button type="button" data-reader-overlay="#ffd9e5" aria-label="Pink overlay" style="--swatch:#ffd9e5"></button><button type="button" data-reader-overlay="#f7ead8" aria-label="Cream overlay" style="--swatch:#f7ead8"></button>
    </div><label class="a11y-range-row"><span class="a11y-range-label">Tint strength</span><input type="range" min="5" max="45" step="1" value="18" data-reader-range="overlay-strength"><output data-reader-output="overlay-strength">18%</output></label></section>

    <section class="a11y-section"><h4>Read aloud</h4>
      <div class="a11y-read-settings"><label class="a11y-field"><span>Voice</span><select data-reader-voice><option value="">Browser default</option></select></label><label class="a11y-field"><span>Speed</span><select data-reader-rate><option value="0.75">Slow</option><option value="0.9" selected>Comfortable</option><option value="1">Normal</option><option value="1.15">Fast</option></select></label></div>
      <div class="a11y-grid a11y-read-buttons"><button type="button" class="a11y-chip" data-reader-read-page>Read page</button><button type="button" class="a11y-chip" data-reader-read-selection>Read selection</button><button type="button" class="a11y-chip" data-reader-pause>Pause / resume</button><button type="button" class="a11y-chip" data-reader-stop>Stop reading</button></div>
      <div class="a11y-speaking" data-reader-speaking aria-live="polite"><span>Now reading</span><strong>Ready</strong></div>
      <p class="a11y-shortcut">Tip: select text and press <kbd>Alt</kbd> + <kbd>Shift</kbd> + <kbd>R</kbd>.</p>
    </section>

    <div class="font-adjuster"><span>Text size</span><div class="font-actions"><button type="button" data-font-step="-1" aria-label="Decrease text size">A−</button><button type="button" data-font-step="1" aria-label="Increase text size">A+</button><button type="button" class="reset-btn" data-a11y-reset>Reset all</button></div></div>
    <div id="a11yStatus" class="sr-only" aria-live="polite"></div>
  </aside>
</div>
<div class="reading-guide-line" aria-hidden="true"></div><div class="line-focus-band" aria-hidden="true"></div><div class="a11y-color-overlay" aria-hidden="true"></div>
<?php
}

function render_footer_markup(string $slug='', array $page=[]): void {
    $logos=Database::connection()->query('SELECT * FROM partner_logos WHERE is_active=1 ORDER BY sort_order,id')->fetchAll();
    $footerLogo=media_url(Settings::get('footer_logo_path',Settings::get('logo_path','assets/images/vlc-logo.png')));
    do_action('vlc_before_footer',$slug,$page);
    ?><footer class="site-footer"><div class="container footer-top"><div class="footer-brand"><a class="brand footer-brand-logo" href="<?=h(base_url('index.html'))?>" aria-label="Home"><img class="brand-logo" src="<?=h($footerLogo)?>" alt="<?=h(Settings::get('site_name'))?>"></a><p><?=h(Settings::get('footer_description'))?></p><div class="charity-note"><?=h(Settings::get('footer_note'))?></div></div>
<div class="footer-col"><h3><?=h(Settings::get('footer_quick_links_heading','Quick Links'))?></h3><ul class="footer-links"><?php foreach(nav_items() as $n): ?><li><a href="<?=h($n['url'])?>"><?=h($n['label'])?></a></li><?php endforeach; ?></ul></div>
<div class="footer-col"><h3><?=h(Settings::get('footer_company_heading','Company Info'))?></h3><ul class="footer-links"><li><?=h(Settings::get('footer_company_number_label','Company Number'))?><br><strong><?=h(Settings::get('company_number'))?></strong></li><li><?=h(Settings::get('footer_charity_number_label','Charity Number'))?><br><strong><?=h(Settings::get('charity_number'))?></strong></li><li><?=h(Settings::get('footer_working_hours_label','Working Hours'))?><br><strong><?=h(Settings::get('working_hours'))?></strong></li></ul></div>
<div class="footer-col footer-contact"><h3><?=h(Settings::get('footer_contact_heading','Contact Info'))?></h3><ul class="footer-links"><li><?=h(Settings::get('address'))?></li><li><?=h(Settings::get('footer_reception_label','Main Reception'))?><br><a href="tel:<?=h(preg_replace('/\D+/','',Settings::get('main_phone')))?>"><strong><?=h(Settings::get('main_phone'))?></strong></a></li><li><a href="mailto:<?=h(Settings::get('contact_email'))?>"><?=h(Settings::get('contact_email'))?></a></li></ul></div></div>
<?php if($logos && Settings::bool('show_partner_logos',true)): ?><div class="footer-partners-wrap"><div class="container"><div class="footer-partner-marquee" aria-label="Accreditations and commitments"><div class="footer-partner-track"><?php for($pass=0;$pass<2;$pass++): foreach($logos as $logo): ?><span class="partner-logo"<?=$pass?' aria-hidden="true"':''?>><?php if($logo['url']): ?><a href="<?=h($logo['url'])?>" target="_blank" rel="noopener"><?php endif; ?><img src="<?=h(media_url($logo['image_path']))?>" alt="<?=$pass?'':h($logo['name'])?>"><?php if($logo['url']): ?></a><?php endif; ?></span><?php endforeach; endfor; ?></div></div></div></div><?php endif; ?>
<div class="container footer-bottom"><span><?=h(Settings::get('copyright_text','© '.date('Y').' virtuallearningcollege.'))?></span><span><?=h(Settings::get('tagline'))?></span></div></footer>
<button class="back-top" type="button" aria-label="Back to top">↑</button>
<div class="modal" id="promoModal" aria-hidden="true"><div class="modal-card"><button class="modal-close" type="button" aria-label="Close">×</button><h3><?=h(Settings::get('promo_title','School Promo Ad'))?></h3><p><?=h(Settings::get('promo_text','Learn more about Virtual Learning College.'))?></p><?php $pv=Settings::get('promo_video_url'); if($pv): ?><div class="video-placeholder"><iframe src="<?=h($pv)?>" title="College promotional video" loading="lazy" allowfullscreen></iframe></div><?php else: ?><div class="video-placeholder"><div><div style="font-size:62px">▶</div><strong><?=h(Settings::get('site_name'))?> Promo</strong></div></div><?php endif; ?></div></div>
<?php render_quick_contact_modal(); ?>
<?php render_accessibility_toolkit(); ?>
<div id="google_translate_element" class="google-translate-engine notranslate" translate="no" aria-hidden="true"></div>
<script>
window.VLC_BACKEND={contactEndpoint:<?=json_encode(base_url('api/contact.php'))?>};
window.VLC_TRANSLATE={pageLanguage:'en',includedLanguages:<?=json_encode(implode(',',google_translate_active_codes()))?>};
window.googleTranslateElementInit=function(){
  if(!window.google || !google.translate || !google.translate.TranslateElement) return;
  new google.translate.TranslateElement({pageLanguage:'en',includedLanguages:window.VLC_TRANSLATE.includedLanguages,autoDisplay:false},'google_translate_element');
  document.dispatchEvent(new CustomEvent('vlc:google-translate-ready'));
};
</script>
<script src="<?=h(versioned_asset_url('assets/js/main.js'))?>"></script>
<script src="<?=h(versioned_asset_url('assets/js/quick-contact.js'))?>"></script>
<script src="<?=h(versioned_asset_url('assets/js/home-video.js'))?>"></script>
<script src="<?=h(versioned_asset_url('assets/js/curriculum-sticky.js'))?>"></script>
<?php if(Settings::bool('a11y_enabled',true)): ?><script src="<?=h(versioned_asset_url('assets/js/reading-tools.js'))?>"></script><?php endif; ?>
<script src="https://translate.google.com/translate_a/element.js?cb=googleTranslateElementInit" async></script>
<?=Settings::get('custom_footer_html')?><?php do_action('vlc_footer',$slug,$page); ?></body></html><?php
}

function render_site_page(string $slug): void {
    if(Settings::bool('maintenance_mode',false) && !Auth::check()){
        http_response_code(503);
        echo '<!doctype html><meta charset="utf-8"><title>Maintenance</title><style>body{font-family:Arial;display:grid;place-items:center;min-height:100vh;margin:0;background:#244475;color:white}.x{max-width:650px;padding:40px;text-align:center}</style><div class="x"><h1>'.h(Settings::get('site_name')).'</h1><p>'.h(Settings::get('maintenance_message','We are making improvements. Please check back shortly.')).'</p></div>';
        return;
    }
    $page=page_row($slug);
    if(!$page || (!$page['is_published']&&!Auth::check())){ http_response_code(404); exit('Page not found.'); }

    render_header_markup($slug,$page);
    $html=tokenized_content((string)$page['body_html']);
    if(str_contains($html,'{{partner_directory}}')) $html=str_replace('{{partner_directory}}',partner_directory_markup(),$html);
    $html=rewrite_local_media_urls($html);
    $html=PluginManager::renderShortcodes($html);
    if($slug==='home'){
        $html=apply_home_hero_mode($html);
        $html=apply_home_feature_video($html);
    } else {
        $html=enhance_inner_page_hero($html,$page);
    }
    if($slug==='contact'){
        $hidden=csrf_field().'<input type="text" name="website" value="" tabindex="-1" autocomplete="off" class="sr-only" aria-hidden="true">';
        $html=str_replace('<form data-contact-form novalidate>','<form data-contact-form novalidate action="'.h(base_url('api/contact.php')).'" method="post">'.$hidden,$html);
    }
    $html=(string)apply_filters('vlc_page_html',$html,$page,$slug);
    do_action('vlc_before_main',$slug,$page);
    echo '<main id="mainContent">'.$html.'</main>';
    do_action('vlc_after_main',$slug,$page);
    render_footer_markup($slug,$page);
}
