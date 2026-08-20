<?php
function page_row(string $slug): ?array {
    $stmt=Database::connection()->prepare('SELECT * FROM pages WHERE slug=? LIMIT 1'); $stmt->execute([$slug]); return $stmt->fetch() ?: null;
}
function tokenized_content(string $html): string {
    $tokens=[
        '{{site_name}}'=>Settings::get('site_name','Virtual Learning College'), '{{tagline}}'=>Settings::get('tagline','Learn Anywhere. Succeed Everywhere.'),
        '{{main_phone}}'=>Settings::get('main_phone','0121 716 4247'), '{{mobile_phone}}'=>Settings::get('mobile_phone','07848 288 111'), '{{contact_email}}'=>Settings::get('contact_email','hello@virtuallearningcollege.org.uk'),
        '{{working_hours}}'=>Settings::get('working_hours','Mon - Fri 9am till 4pm'), '{{company_number}}'=>Settings::get('company_number','CE039845'), '{{charity_number}}'=>Settings::get('charity_number','1213091'),
        '{{address}}'=>Settings::get('address','Virtual Learning College Office 1, Izabella House 24–26 Regent Place City Centre, Birmingham, B1 3NJ'),
        '{{address_short_html}}'=>nl2br(h(Settings::get('address_short','Office 1, Izabella House\n24–26 Regent Place, B1 3NJ'))),
        '{{portal_url}}'=>Settings::get('portal_url','https://portal.virtuallearningcollege.org.uk'), '{{prospectus_url}}'=>Settings::get('prospectus_url','#'), '{{booklet_url}}'=>Settings::get('booklet_url','#'), '{{maps_url}}'=>Settings::get('maps_url','#')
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
    $posterAttr = $poster !== '' ? ' poster="'.h($poster).'"' : '';
    $class = $variant === 'background' ? 'hero-video-background' : 'hero-video-side-media';
    $style = ' style="--hero-video-fit:'.h($fit).';--hero-video-position:'.h($position).';'.($variant === 'background' ? '--hero-video-overlay-opacity:'.number_format($overlay,2,'.','') : '').'"';
    return '<div class="'.$class.'" aria-hidden="true"'.$style.'>'
        .'<video autoplay muted loop playsinline preload="metadata"'.$posterAttr.'>'
        .($mobile !== '' ? '<source media="(max-width:700px)" src="'.h($mobile).'" type="video/mp4">' : '')
        .'<source src="'.h($url).'" type="video/mp4">'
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
        return preg_replace(
            '/<section class="home-hero">/',
            '<section class="home-hero hero-mode-video-bg">'.$media,
            $html,
            1
        ) ?? $html;
    }

    $media = home_hero_video_markup('side');
    if ($media === '') return $html;
    $html = preg_replace('/<section class="home-hero">/', '<section class="home-hero hero-mode-video-side">', $html, 1) ?? $html;
    return preg_replace(
        '/<div class="container hero-slider">/',
        '<div class="container hero-slider">'.$media,
        $html,
        1
    ) ?? $html;
}

function nav_items(): array {
    $rows=Database::connection()->query('SELECT * FROM nav_items WHERE is_active=1 ORDER BY parent_id IS NOT NULL, sort_order, id')->fetchAll();
    $tree=[]; foreach($rows as $r){ if(empty($r['parent_id'])){$r['children']=[];$tree[$r['id']]=$r;} }
    foreach($rows as $r){ if(!empty($r['parent_id'])&&isset($tree[$r['parent_id']]))$tree[$r['parent_id']]['children'][]=$r; }
    return array_values($tree);
}
function current_active_for_url(string $url,string $slug): bool {
    $u=strtolower($url); if($slug==='home') return in_array($u,['index.html','index.php','/',''],true); return str_contains($u,strtolower($slug));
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
function render_header_markup(string $slug, array $page): void {
    $logo=Settings::get('logo_path','assets/images/vlc-logo.png'); $theme=Settings::get('primary_color','#244475'); $meta=$page['meta_description']?:Settings::get('default_meta_description','Flexible, inclusive and high-quality online education from Virtual Learning College.');
    $title=$page['meta_title']?:$page['title'].' | '.Settings::get('site_name','Virtual Learning College'); $home=$slug==='home';
    $langs=Database::connection()->query('SELECT * FROM languages WHERE is_active=1 ORDER BY sort_order,id')->fetchAll();
    ?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="theme-color" content="<?=h($theme)?>"><title><?=h($title)?></title><meta name="description" content="<?=h($meta)?>">
<?php if(Settings::get('favicon_path')!==''): ?><link rel="icon" href="<?=h(Settings::get('favicon_path'))?>"><?php endif; ?>
<link rel="stylesheet" href="assets/css/style.css"><style>:root{--primary:<?=h(Settings::get('primary_color','#244475'))?>;--secondary:<?=h(Settings::get('secondary_color','#0C84B2'))?>;--green:<?=h(Settings::get('accent_color','#3A9321'))?>}</style><?=Settings::get('custom_head_html')?>
</head><body class="<?=$home?'home-page':'inner-page'?>"><a class="skip-link" href="#mainContent">Skip to content</a>
<header class="site-header<?=$home?'':' inner'?>"><?php if(Settings::bool('topbar_enabled',true)): ?><div class="topbar"><div class="container topbar-inner"><div><?=Settings::get('topbar_message','<strong>Partner with Us to Support Every Learner’s Journey</strong> — Flexible virtual education for alternative pathways.')?></div><div class="topbar-right"><span><?=h(Settings::get('working_hours'))?></span><a href="tel:<?=h(preg_replace('/\D+/','',Settings::get('main_phone')))?>"><?=h(Settings::get('main_phone'))?></a></div></div></div><?php endif; ?>
<div class="container navbar"><a class="brand" href="index.html" aria-label="<?=h(Settings::get('site_name'))?> home"><img class="brand-logo" src="<?=h($logo)?>" alt="<?=h(Settings::get('site_name'))?>"></a>
<ul class="nav-links" id="mainNav"><?php foreach(nav_items() as $item): $active=current_active_for_url($item['url'],$slug)||array_filter($item['children'],fn($c)=>current_active_for_url($c['url'],$slug)); ?>
<li class="<?=count($item['children'])?'has-sub mega-parent':''?>"><a class="<?=$active?'active':''?>" href="<?=h($item['url'])?>"<?=$item['new_tab']?' target="_blank" rel="noopener"':''?>><?=h($item['label'])?><?php if($item['children']): ?> <span class="nav-caret" aria-hidden="true"></span><?php endif; ?></a>
<?php if($item['children']): ?><div class="mega-menu"><div class="mega-menu-panel"><div class="mega-menu-media"><img src="<?=h(Settings::get('mega_menu_image','assets/images/online-learning-collage.jpg'))?>" alt=""><div class="mega-media-copy"><strong><?=h(Settings::get('mega_menu_title','Discover VLC'))?></strong><span><?=h(Settings::get('mega_menu_text','Explore our mission, values, support and curriculum pathways.'))?></span></div></div><div class="mega-menu-links"><?php foreach($item['children'] as $child): ?><a href="<?=h($child['url'])?>"<?=$child['new_tab']?' target="_blank" rel="noopener"':''?>><strong><?=h($child['label'])?></strong><small><?=h($child['description'])?></small></a><?php endforeach; ?></div></div></div><?php endif; ?></li><?php endforeach; ?></ul>
<div class="nav-actions"><div class="language-switcher notranslate" translate="no"><button class="lang-toggle" type="button" aria-expanded="false" aria-controls="languageDropdown"><span class="lang-current">Language</span><span class="nav-caret small" aria-hidden="true"></span></button><div class="language-dropdown" id="languageDropdown"><label class="sr-only" for="languageSearch">Search language</label><input id="languageSearch" class="language-search" type="search" placeholder="Search language" autocomplete="off"><div class="language-list"><?php foreach($langs as $i=>$l): $googleCode=google_translate_language_code((string)$l['code'],(string)$l['name']); ?><button type="button" class="language-option<?=$i===0?' is-active':''?>" data-lang="<?=h($l['name'])?>" data-lang-code="<?=h($googleCode)?>"<?=$googleCode===''?' disabled title="Enter a valid Google Translate code in Admin > Languages"':''?>><?=h($l['name'])?></button><?php endforeach; ?></div><div class="language-status" data-translate-status aria-live="polite"></div><div class="language-powered">Powered by Google Translate</div></div></div>
<button class="a11y-header-btn" type="button" data-open-a11y aria-controls="accessibilityPanel">Accessibility</button><a class="btn btn-light nav-login" href="<?=h(Settings::get('portal_url','#'))?>" target="_blank" rel="noopener"><?=h(Settings::get('portal_label','Referrer Login'))?></a><button class="menu-toggle" type="button" aria-label="Open menu" aria-controls="mainNav" aria-expanded="false">☰</button></div></div></header>
<?php
}
function render_footer_markup(): void {
    $logos=Database::connection()->query('SELECT * FROM partner_logos WHERE is_active=1 ORDER BY sort_order,id')->fetchAll(); $footerLogo=Settings::get('footer_logo_path',Settings::get('logo_path','assets/images/vlc-logo.png'));
    ?><footer class="site-footer"><div class="container footer-top"><div class="footer-brand"><a class="brand footer-brand-logo" href="index.html" aria-label="Home"><img class="brand-logo" src="<?=h($footerLogo)?>" alt="<?=h(Settings::get('site_name'))?>"></a><p><?=h(Settings::get('footer_description'))?></p><div class="charity-note"><?=h(Settings::get('footer_note'))?></div></div>
<div class="footer-col"><h3>Quick Links</h3><ul class="footer-links"><?php foreach(nav_items() as $n): ?><li><a href="<?=h($n['url'])?>"><?=h($n['label'])?></a></li><?php endforeach; ?></ul></div>
<div class="footer-col"><h3>Company Info</h3><ul class="footer-links"><li>Company Number<br><strong><?=h(Settings::get('company_number'))?></strong></li><li>Charity Number<br><strong><?=h(Settings::get('charity_number'))?></strong></li><li>Working Hours<br><strong><?=h(Settings::get('working_hours'))?></strong></li></ul></div>
<div class="footer-col footer-contact"><h3>Contact Info</h3><ul class="footer-links"><li><?=h(Settings::get('address'))?></li><li>Main Reception<br><a href="tel:<?=h(preg_replace('/\D+/','',Settings::get('main_phone')))?>"><strong><?=h(Settings::get('main_phone'))?></strong></a></li><li><a href="mailto:<?=h(Settings::get('contact_email'))?>"><?=h(Settings::get('contact_email'))?></a></li></ul></div></div>
<?php if($logos && Settings::bool('show_partner_logos',true)): ?><div class="footer-partners-wrap"><div class="container"><div class="footer-partner-marquee" aria-label="Accreditations and commitments"><div class="footer-partner-track"><?php for($pass=0;$pass<2;$pass++): foreach($logos as $logo): ?><span class="partner-logo"<?=$pass?' aria-hidden="true"':''?>><?php if($logo['url']): ?><a href="<?=h($logo['url'])?>" target="_blank" rel="noopener"><?php endif; ?><img src="<?=h($logo['image_path'])?>" alt="<?=$pass?'':h($logo['name'])?>"><?php if($logo['url']): ?></a><?php endif; ?></span><?php endforeach; endfor; ?></div></div></div></div><?php endif; ?>
<div class="container footer-bottom"><span><?=h(Settings::get('copyright_text','© '.date('Y').' virtuallearningcollege.'))?></span><span><?=h(Settings::get('tagline'))?></span></div></footer>
<button class="back-top" type="button" aria-label="Back to top">↑</button>
<div class="modal" id="promoModal" aria-hidden="true"><div class="modal-card"><button class="modal-close" type="button" aria-label="Close">×</button><h3><?=h(Settings::get('promo_title','School Promo Ad'))?></h3><p><?=h(Settings::get('promo_text','Learn more about Virtual Learning College.'))?></p><?php $pv=Settings::get('promo_video_url'); if($pv): ?><div class="video-placeholder"><iframe src="<?=h($pv)?>" title="College promotional video" loading="lazy" allowfullscreen></iframe></div><?php else: ?><div class="video-placeholder"><div><div style="font-size:62px">▶</div><strong><?=h(Settings::get('site_name'))?> Promo</strong></div></div><?php endif; ?></div></div>
<div class="a11y-shell"><button class="accessibility-fab" type="button" data-open-a11y aria-controls="accessibilityPanel">Accessibility</button><aside class="accessibility-panel" id="accessibilityPanel" aria-hidden="true"><div class="a11y-head"><div><strong>Accessibility tools</strong><p>Helpful viewing tools for readers, low vision, dyslexia and reduced-motion browsing.</p></div><button class="a11y-close" type="button" aria-label="Close accessibility tools">×</button></div><div class="a11y-grid"><button type="button" class="a11y-chip" data-a11y-toggle="theme-dark">Dark mode</button><button type="button" class="a11y-chip" data-a11y-toggle="theme-high-contrast">High contrast</button><button type="button" class="a11y-chip" data-a11y-toggle="dyslexia-font">Reader font</button><button type="button" class="a11y-chip" data-a11y-toggle="links-underlined">Underline links</button><button type="button" class="a11y-chip" data-a11y-toggle="reduce-motion">Reduce motion</button><button type="button" class="a11y-chip" data-a11y-toggle="reading-guide">Reading guide</button><button type="button" class="a11y-chip" data-a11y-read>Read page aloud</button><button type="button" class="a11y-chip" data-a11y-stop>Stop reading</button></div><div class="font-adjuster"><span>Text size</span><div class="font-actions"><button type="button" data-font-step="-1" aria-label="Decrease text size">A−</button><button type="button" data-font-step="1" aria-label="Increase text size">A+</button><button type="button" class="reset-btn" data-a11y-reset>Reset</button></div></div><div id="a11yStatus" class="sr-only" aria-live="polite"></div></aside></div><div class="reading-guide-line" aria-hidden="true"></div>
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
<script src="assets/js/main.js"></script>
<script src="https://translate.google.com/translate_a/element.js?cb=googleTranslateElementInit" async></script><?=Settings::get('custom_footer_html')?></body></html><?php
}
function render_site_page(string $slug): void {
    if(Settings::bool('maintenance_mode',false) && !Auth::check()){ http_response_code(503); echo '<!doctype html><meta charset="utf-8"><title>Maintenance</title><style>body{font-family:Arial;display:grid;place-items:center;min-height:100vh;margin:0;background:#244475;color:white}.x{max-width:650px;padding:40px;text-align:center}</style><div class="x"><h1>'.h(Settings::get('site_name')).'</h1><p>'.h(Settings::get('maintenance_message','We are making improvements. Please check back shortly.')).'</p></div>'; return; }
    $page=page_row($slug); if(!$page || (!$page['is_published']&&!Auth::check())){ http_response_code(404); exit('Page not found.'); }
    render_header_markup($slug,$page); $html=tokenized_content((string)$page['body_html']);
    if($slug==='home') $html=apply_home_hero_mode($html);
    if($slug==='contact'){
        $hidden=csrf_field().'<input type="text" name="website" value="" tabindex="-1" autocomplete="off" class="sr-only" aria-hidden="true">';
        $html=str_replace('<form data-contact-form novalidate>','<form data-contact-form novalidate action="'.h(base_url('api/contact.php')).'" method="post">'.$hidden,$html);
    }
    echo '<main id="mainContent">'.$html.'</main>'; render_footer_markup();
}
