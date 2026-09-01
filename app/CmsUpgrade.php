<?php
final class CmsUpgrade
{
    private static bool $ran = false;

    public static function run(): void
    {
        if (self::$ran) return;
        self::$ran = true;
        $pdo = Database::connection();

        $pdo->exec("CREATE TABLE IF NOT EXISTS mega_menus (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            parent_nav_id INT UNSIGNED NOT NULL UNIQUE,
            title VARCHAR(190) NOT NULL DEFAULT '',
            description TEXT NULL,
            image_path VARCHAR(500) NOT NULL DEFAULT '',
            image_alt VARCHAR(255) NOT NULL DEFAULT '',
            is_enabled TINYINT(1) NOT NULL DEFAULT 1,
            created_at DATETIME NOT NULL,
            updated_at DATETIME NOT NULL,
            INDEX(parent_nav_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        $pdo->exec("CREATE TABLE IF NOT EXISTS plugins (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            slug VARCHAR(120) NOT NULL UNIQUE,
            name VARCHAR(190) NOT NULL,
            version VARCHAR(60) NOT NULL DEFAULT '',
            description TEXT NULL,
            author VARCHAR(190) NOT NULL DEFAULT '',
            is_active TINYINT(1) NOT NULL DEFAULT 0,
            installed_at DATETIME NOT NULL,
            updated_at DATETIME NOT NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        $pdo->exec("CREATE TABLE IF NOT EXISTS cms_migrations (
            migration_key VARCHAR(120) PRIMARY KEY,
            applied_at DATETIME NOT NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        $pdo->exec("CREATE TABLE IF NOT EXISTS quick_contact_fields (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            field_key VARCHAR(80) NOT NULL UNIQUE,
            label VARCHAR(190) NOT NULL,
            field_type VARCHAR(30) NOT NULL DEFAULT 'text',
            placeholder VARCHAR(255) NOT NULL DEFAULT '',
            options_text TEXT NULL,
            is_required TINYINT(1) NOT NULL DEFAULT 0,
            is_active TINYINT(1) NOT NULL DEFAULT 1,
            sort_order INT NOT NULL DEFAULT 10,
            created_at DATETIME NOT NULL,
            updated_at DATETIME NOT NULL,
            INDEX(sort_order),
            INDEX(is_active)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        // Page hero media was added after the original VLC schema. These ALTERs are
        // intentionally idempotent so existing installs upgrade without an SQL import.
        self::addColumnIfMissing($pdo, 'pages', 'hero_image_path', "VARCHAR(500) NOT NULL DEFAULT '' AFTER meta_description");
        self::addColumnIfMissing($pdo, 'pages', 'hero_image_alt', "VARCHAR(255) NOT NULL DEFAULT '' AFTER hero_image_path");

        self::seedQuickContactFields($pdo);
        self::applyV4ContentPatch($pdo);
        self::applyV5ContentPatch($pdo);
    }

    private static function addColumnIfMissing(PDO $pdo, string $table, string $column, string $definition): void
    {
        try {
            $stmt = $pdo->query("SHOW COLUMNS FROM `{$table}` LIKE ".$pdo->quote($column));
            if (!$stmt || !$stmt->fetch()) $pdo->exec("ALTER TABLE `{$table}` ADD COLUMN `{$column}` {$definition}");
        } catch (Throwable $e) {
            error_log('VLC database upgrade warning: '.$e->getMessage());
        }
    }

    private static function seedQuickContactFields(PDO $pdo): void
    {
        try {
            $count=(int)$pdo->query('SELECT COUNT(*) FROM quick_contact_fields')->fetchColumn();
            if($count>0) return;
            $stmt=$pdo->prepare('INSERT INTO quick_contact_fields(field_key,label,field_type,placeholder,options_text,is_required,is_active,sort_order,created_at,updated_at) VALUES(?,?,?,?,?,?,1,?,NOW(),NOW())');
            $stmt->execute(['name','Name','text','Your name','',1,10]);
            $stmt->execute(['email','Email','email','you@example.com','',1,20]);
            $stmt->execute(['phone','Phone','tel','Your phone number','',1,30]);
            $stmt->execute(['message','Short message','textarea','How can we help?','',1,40]);
        } catch (Throwable $e) {
            error_log('VLC quick contact seed warning: '.$e->getMessage());
        }
    }

    private static function applyV4ContentPatch(PDO $pdo): void
    {
        try {
            $check=$pdo->prepare('SELECT migration_key FROM cms_migrations WHERE migration_key=? LIMIT 1');
            $check->execute(['cms_patch_v4']);
            if((string)$check->fetchColumn()==='cms_patch_v4') return;

            $pdo->beginTransaction();

            // Keep Curriculum inside the About Us mega menu only.
            $aboutId=(int)$pdo->query("SELECT id FROM nav_items WHERE parent_id IS NULL AND (url='about.html' OR label='About Us') ORDER BY id LIMIT 1")->fetchColumn();
            if($aboutId>0){
                $pdo->prepare("UPDATE nav_items SET is_active=0,updated_at=NOW() WHERE parent_id IS NULL AND url='curriculum.html'")->execute();
                $pdo->prepare("UPDATE nav_items SET parent_id=?,is_active=1,sort_order=50,updated_at=NOW() WHERE url='curriculum.html' AND parent_id IS NOT NULL")->execute([$aboutId]);
                self::ensureNavItem($pdo,$aboutId,'Community Impact','index.html#grassroots-football','See how VLC supports grassroots football and positive opportunities for young people.',70,1,0);
            }

            // Main navigation tabs requested by the user.
            self::ensureNavItem($pdo,null,'Accreditation & Partnerships','accreditation-partnerships.html','',35,1,0);
            self::ensureNavItem($pdo,null,'Exam Centre','exam-centre.html','',36,1,0);

            // Create new editable CMS pages. Existing pages with these slugs are left intact.
            self::ensurePage($pdo,'accreditation-partnerships','Accreditation & Partnerships','Accreditation & Partnerships | Virtual Learning College','Accreditations, approvals and organisations connected with Virtual Learning College.',self::accreditationPageHtml(),'https://images.pexels.com/photos/3184418/pexels-photo-3184418.jpeg?auto=compress&cs=tinysrgb&w=1600','Education partnerships and accreditation');
            self::ensurePage($pdo,'exam-centre','Exam Centre','Pearson Edexcel Exam Centre | Virtual Learning College','Pearson Edexcel Functional Skills exam centre offering flexible paper-based, on-screen, centre and remote assessment options.',self::examCentrePageHtml(),'https://images.pexels.com/photos/5905714/pexels-photo-5905714.jpeg?auto=compress&cs=tinysrgb&w=1600','Student taking an online assessment from home');

            // Fix Get Help so its banner uses the same standard page hero as every other inner page.
            $stmt=$pdo->prepare("SELECT body_html FROM pages WHERE slug='get-help' LIMIT 1");
            $stmt->execute();
            $help=(string)$stmt->fetchColumn();
            if($help!==''){
                $help=str_replace('<section class="help-hero">','<section class="page-hero help-hero">',$help);
                $help=str_replace('class="text-white-muted"','class="text-white-muted help-quote-description"',$help);
                $pdo->prepare("UPDATE pages SET body_html=?,updated_at=NOW() WHERE slug='get-help'")->execute([$help]);
                $pdo->prepare("UPDATE pages SET hero_image_path=CASE WHEN hero_image_path='' THEN ? ELSE hero_image_path END, hero_image_alt=CASE WHEN hero_image_alt='' THEN ? ELSE hero_image_alt END,updated_at=NOW() WHERE slug='get-help'")->execute(['https://images.pexels.com/photos/3958376/pexels-photo-3958376.jpeg?auto=compress&cs=tinysrgb&w=1600','A supportive counselling conversation']);
            }

            // Remove the unwanted sentence-ending full stop after policy email links.
            $pdo->exec("UPDATE pages SET body_html=REPLACE(body_html, '{{contact_email}}</a>.</p>', '{{contact_email}}</a></p>') WHERE body_html LIKE '%{{contact_email}}</a>.</p>%'");
            $pdo->exec("UPDATE pages SET body_html=REPLACE(body_html, 'hello@virtuallearningcollege.org.uk</a>.</p>', 'hello@virtuallearningcollege.org.uk</a></p>') WHERE body_html LIKE '%hello@virtuallearningcollege.org.uk</a>.</p>%'");

            // Put curriculum cards in the requested order: English, Maths, Science, Functional Skills.
            $stmt=$pdo->prepare("SELECT body_html FROM pages WHERE slug='curriculum' LIMIT 1");
            $stmt->execute();
            $curriculum=(string)$stmt->fetchColumn();
            if($curriculum!==''){
                $reordered=self::reorderCurriculum($curriculum);
                if($reordered!==$curriculum)$pdo->prepare("UPDATE pages SET body_html=?,updated_at=NOW() WHERE slug='curriculum'")->execute([$reordered]);
            }

            // Mark this patch as complete without adding a user-facing website setting.
            $marker=$pdo->prepare("INSERT INTO cms_migrations(migration_key,applied_at) VALUES('cms_patch_v4',NOW()) ON DUPLICATE KEY UPDATE applied_at=VALUES(applied_at)");
            $marker->execute();
            $pdo->commit();
        } catch (Throwable $e) {
            if($pdo->inTransaction()) $pdo->rollBack();
            error_log('VLC v4 content patch warning: '.$e->getMessage());
        }
    }

    private static function ensureNavItem(PDO $pdo, ?int $parentId, string $label, string $url, string $description, int $sort, int $active, int $newTab): void
    {
        if($parentId===null){
            $q=$pdo->prepare('SELECT id FROM nav_items WHERE parent_id IS NULL AND url=? LIMIT 1');
            $q->execute([$url]);
        }else{
            $q=$pdo->prepare('SELECT id FROM nav_items WHERE parent_id=? AND url=? LIMIT 1');
            $q->execute([$parentId,$url]);
        }
        $id=(int)$q->fetchColumn();
        if($id){
            $u=$pdo->prepare('UPDATE nav_items SET label=?,description=?,sort_order=?,is_active=?,new_tab=?,updated_at=NOW() WHERE id=?');
            $u->execute([$label,$description,$sort,$active,$newTab,$id]);
            return;
        }
        $i=$pdo->prepare('INSERT INTO nav_items(parent_id,label,url,description,sort_order,is_active,new_tab,created_at,updated_at) VALUES(?,?,?,?,?,?,?,NOW(),NOW())');
        $i->execute([$parentId,$label,$url,$description,$sort,$active,$newTab]);
    }

    private static function ensurePage(PDO $pdo, string $slug, string $title, string $metaTitle, string $metaDescription, string $body, string $heroImage, string $heroAlt): void
    {
        $q=$pdo->prepare('SELECT id FROM pages WHERE slug=? LIMIT 1');
        $q->execute([$slug]);
        if($q->fetchColumn()) return;
        $i=$pdo->prepare('INSERT INTO pages(slug,title,meta_title,meta_description,hero_image_path,hero_image_alt,body_html,is_published,updated_at,created_at) VALUES(?,?,?,?,?,?,?,1,NOW(),NOW())');
        $i->execute([$slug,$title,$metaTitle,$metaDescription,$heroImage,$heroAlt,$body]);
    }

    private static function reorderCurriculum(string $html): string
    {
        if(!preg_match_all('/<article class="curriculum-scroll-card[^"]*" id="(maths|science|english|functional)"[\s\S]*?<\/article>/i',$html,$matches,PREG_OFFSET_CAPTURE)) return $html;
        if(count($matches[0])<4) return $html;
        $cards=[];
        foreach($matches[0] as $idx=>$hit){ $cards[strtolower($matches[1][$idx][0])]=$hit[0]; }
        foreach(['english','maths','science','functional'] as $key) if(!isset($cards[$key])) return $html;
        $order=['english'=>['01','GCSE English Language'],'maths'=>['02','GCSE Maths'],'science'=>['03','GCSE Science'],'functional'=>['04','Functional Skills']];
        foreach($order as $key=>[$code,$title]){
            $block=$cards[$key];
            $block=preg_replace('/curriculum-scroll-card\s+is-active/','curriculum-scroll-card',$block,1)??$block;
            $block=preg_replace('/data-course-code="[^"]*"/','data-course-code="'.$code.'"',$block,1)??$block;
            $block=preg_replace_callback('/(<div class="course-card-head"><span>)[^<]*(<\/span>)/', static function(array $m) use ($code): string { return $m[1].$code.$m[2]; }, $block,1)??$block;
            if($key==='english') $block=preg_replace('/class="curriculum-scroll-card"/','class="curriculum-scroll-card is-active"',$block,1)??$block;
            $cards[$key]=$block;
        }
        $first=$matches[0][0][1];
        $lastHit=$matches[0][count($matches[0])-1];
        $end=$lastHit[1]+strlen($lastHit[0]);
        $html=substr($html,0,$first).implode("\n      ",[$cards['english'],$cards['maths'],$cards['science'],$cards['functional']]).substr($html,$end);
        $tabs='<div class="course-tabs">\n        <a href="#english">GCSE English Language</a>\n        <a href="#maths">GCSE Maths</a>\n        <a href="#science">GCSE Science</a>\n        <a href="#functional">Functional Skills English &amp; Maths</a>\n      </div>';
        $html=preg_replace('/<div class="course-tabs">[\s\S]*?<\/div>/',$tabs,$html,1)??$html;
        if(preg_match('/id="english"[^>]*data-course-image="([^"]+)"[^>]*data-course-title="([^"]+)"/i',$cards['english'],$m)){
            $html=preg_replace('/<img id="curriculumVisual" src="[^"]*" alt="[^"]*">/','<img id="curriculumVisual" src="'.$m[1].'" alt="Student studying GCSE English Language online">',$html,1)??$html;
            $html=preg_replace('/<span id="curriculumVisualCode">[^<]*<\/span>/','<span id="curriculumVisualCode">01</span>',$html,1)??$html;
            $html=preg_replace('/<strong id="curriculumVisualTitle">[^<]*<\/strong>/','<strong id="curriculumVisualTitle">GCSE English Language</strong>',$html,1)??$html;
        }
        return $html;
    }

    private static function applyV5ContentPatch(PDO $pdo): void
    {
        try {
            $check=$pdo->prepare('SELECT migration_key FROM cms_migrations WHERE migration_key=? LIMIT 1');
            $check->execute(['cms_patch_v5_curriculum_repair']);
            if((string)$check->fetchColumn()==='cms_patch_v5_curriculum_repair') return;

            $pdo->beginTransaction();
            $stmt=$pdo->prepare("SELECT body_html FROM pages WHERE slug='curriculum' LIMIT 1");
            $stmt->execute();
            $curriculum=(string)$stmt->fetchColumn();
            if($curriculum!==''){
                $section=self::curriculumScrollSectionHtml();
                $repaired=preg_replace('/<section class="section curriculum-scroll-section">[\s\S]*?<\/section>/', $section, $curriculum, 1);
                if(!is_string($repaired) || $repaired==='') $repaired=$curriculum;

                $tabs=<<<'HTML'
<div class="course-tabs">
        <a href="#english">GCSE English Language</a>
        <a href="#maths">GCSE Maths</a>
        <a href="#science">GCSE Science</a>
        <a href="#functional">Functional Skills English &amp; Maths</a>
      </div>
HTML;
                $tabFixed=preg_replace('/<div class="course-tabs">[\s\S]*?<\/div>/', $tabs, $repaired, 1);
                if(is_string($tabFixed) && $tabFixed!=='') $repaired=$tabFixed;

                $pdo->prepare("UPDATE pages SET body_html=?,updated_at=NOW() WHERE slug='curriculum'")->execute([$repaired]);
            }

            $pdo->prepare("INSERT INTO cms_migrations(migration_key,applied_at) VALUES('cms_patch_v5_curriculum_repair',NOW()) ON DUPLICATE KEY UPDATE applied_at=VALUES(applied_at)")->execute();
            $pdo->commit();
        } catch (Throwable $e) {
            if($pdo->inTransaction()) $pdo->rollBack();
            error_log('VLC v5 curriculum repair warning: '.$e->getMessage());
        }
    }

    private static function curriculumScrollSectionHtml(): string
    {
        return <<<'HTML'
<section class="section curriculum-scroll-section">
  <div class="container curriculum-story">
    <aside class="curriculum-sticky">
      <div class="curriculum-visual-shell"><img id="curriculumVisual" src="https://images.pexels.com/photos/16420237/pexels-photo-16420237.jpeg?auto=compress&amp;cs=tinysrgb&amp;w=1600" alt="Student studying GCSE English Language online"><div class="curriculum-visual-label"><span id="curriculumVisualCode">01</span><strong id="curriculumVisualTitle">GCSE English Language</strong></div></div>
      <div class="curriculum-sticky-copy"><span class="eyebrow">Explore Subjects</span><h2 class="section-title sm">Scroll through each pathway.</h2><p>As you move through the course cards, the subject visual changes with the section while the overview stays in view.</p></div>
    </aside>
    <div class="curriculum-scroll-cards">
      <article class="curriculum-scroll-card is-active" id="english" data-course-image="https://images.pexels.com/photos/16420237/pexels-photo-16420237.jpeg?auto=compress&amp;cs=tinysrgb&amp;w=1600" data-course-title="GCSE English Language" data-course-code="01"><div class="course-card-head"><span>01</span><div><small>GCSE</small><h2>English Language</h2></div></div><p>GCSE English Language supports progression into further education, higher education and employment. It strengthens communication, reading, writing and confident use of language.</p><h4>Where It Helps</h4><div class="career-list"><span>Further Education</span><span>Higher Education</span><span>Business</span><span>Media</span><span>Public Services</span><span>Almost Every Career</span></div></article>
      <article class="curriculum-scroll-card" id="maths" data-course-image="https://images.pexels.com/photos/6958509/pexels-photo-6958509.jpeg?auto=compress&amp;cs=tinysrgb&amp;w=1600" data-course-title="GCSE Maths" data-course-code="02"><div class="course-card-head"><span>02</span><div><small>GCSE</small><h2>Maths</h2></div></div><p>GCSE Maths is an important gateway qualification for employment, college and training. Our live online teaching builds confidence with numbers, problem solving and exam preparation.</p><h4>Possible Careers</h4><div class="career-list"><span>Investment Banking</span><span>Accounting</span><span>Engineering</span><span>Financial Trading</span><span>Game Design</span><span>Software Development</span></div></article>
      <article class="curriculum-scroll-card" id="science" data-course-image="https://images.pexels.com/photos/19895774/pexels-photo-19895774.jpeg?auto=compress&amp;cs=tinysrgb&amp;w=1600" data-course-title="GCSE Science" data-course-code="03"><div class="course-card-head"><span>03</span><div><small>GCSE</small><h2>Science</h2></div></div><p>Science develops an understanding of the material world, scientific methods and how discoveries shape everyday life. Learners build knowledge across key scientific ideas and practical thinking.</p><h4>Possible Careers</h4><div class="career-list"><span>Doctor</span><span>Vet</span><span>Physiotherapy</span><span>Chemistry</span><span>Architecture</span><span>Engineering</span><span>Marine Biology</span></div></article>
      <article class="curriculum-scroll-card" id="functional" data-course-image="https://images.pexels.com/photos/37627829/pexels-photo-37627829.jpeg?auto=compress&amp;cs=tinysrgb&amp;w=1600" data-course-title="Functional Skills English &amp; Maths" data-course-code="04"><div class="course-card-head"><span>04</span><div><small>Functional Skills</small><h2>English &amp; Maths</h2></div></div><p>Functional Skills focus on practical English and Maths used in work, education and everyday life, from writing effective emails to calculating prices and making informed choices.</p><h4>Everyday Skills</h4><div class="career-list"><span>Communication</span><span>Numeracy</span><span>Workplace Skills</span><span>Problem Solving</span><span>Digital Confidence</span></div></article>
    </div>
  </div>
</section>
HTML;
    }

    private static function accreditationPageHtml(): string
    {
        return <<<'HTML'
<section class="page-hero">
  <div class="container">
    <div class="breadcrumb"><a href="index.html">Home</a><span>›</span><span>Accreditation &amp; Partnerships</span></div>
    <h1>Accreditation &amp; Partnerships</h1>
    <p>Explore the accreditations, quality commitments and partner organisations connected with Virtual Learning College.</p>
  </div>
</section>
<section class="section partner-directory-section">
  <div class="container">
    <span class="eyebrow">Accredited. Connected. Trusted.</span>
    <h2 class="section-title sm">Our accreditations and partnerships</h2>
    {{partner_directory}}
  </div>
</section>
HTML;
    }

    private static function examCentrePageHtml(): string
    {
        return <<<'HTML'
<section class="page-hero">
  <div class="container">
    <div class="breadcrumb"><a href="index.html">Home</a><span>›</span><span>Exam Centre</span></div>
    <h1>Exam Centre</h1>
    <p>Your Exams, Your Way — On Our Site or From Home. Now accredited by Pearson Edexcel to deliver Functional Skills exams at every level.</p>
  </div>
</section>
<section class="section exam-intro-section">
  <div class="container exam-page-narrow">
    <span class="eyebrow">Pearson Edexcel Accredited</span>
    <h2 class="section-title sm">We Are a Pearson Edexcel Accredited Exam Centre</h2>
    <div class="prose exam-prose">
      <p>We're proud to share that Virtual Learning College has been officially accredited as an exam centre by Pearson Edexcel. This means we can now offer our learners — and students referred to us by schools, local authorities and other education providers — a trusted, professional environment in which to sit their Functional Skills exams, without ever having to travel far from home.</p>
      <p>As with everything we do, this is about removing barriers. Not every young person can get to a traditional exam hall, and not every young person feels comfortable in one. Our accreditation lets us bring exams to our students on their terms, while keeping every result fully recognised and valid.</p>
    </div>
  </div>
</section>
<section class="section bg-soft">
  <div class="container exam-page-grid">
    <div>
      <span class="eyebrow">Functional Skills</span>
      <h2 class="section-title sm">Functional Skills Exams, at Every Level</h2>
      <p class="lead">We deliver Pearson Edexcel Functional Skills qualifications in English and Maths, covering every stage from Entry Level 1 through Level 2.</p>
    </div>
    <div class="exam-level-grid">
      <div class="exam-level-card"><strong>Entry Level 1</strong></div><div class="exam-level-card"><strong>Entry Level 2</strong></div><div class="exam-level-card"><strong>Entry Level 3</strong></div><div class="exam-level-card"><strong>Level 1</strong></div><div class="exam-level-card"><strong>Level 2</strong></div>
    </div>
    <p class="exam-grid-full">Whatever stage a learner is at, we can assess, prepare and enter them for the exam that matches their ability — with clear next steps once they're ready to progress to the level above.</p>
  </div>
</section>
<section class="section">
  <div class="container">
    <span class="eyebrow">Flexible Exam Options</span>
    <h2 class="section-title sm">Choose the format and setting that works best</h2>
    <p class="lead">We know every learner is different, so we've built our exam centre around choice.</p>
    <div class="grid grid-2 exam-option-grid">
      <article class="card"><h3>Paper-Based or On-Screen</h3><p>Sit your exam using traditional pen-and-paper papers, or take the on-screen digital version — whichever suits the way you work best.</p></article>
      <article class="card"><h3>At Our Centre</h3><p>Come to us and sit your exam in a calm, supervised setting designed to put learners at ease.</p></article>
      <article class="card"><h3>At Home</h3><p>For students who need it, we can arrange invigilated exams remotely, so you can sit your assessment from a familiar, comfortable environment.</p></article>
      <article class="card exam-standard-card"><h3>One Recognised Standard</h3><p>Every combination — paper or digital, centre or home — is delivered to the same Pearson Edexcel standard, so results carry exactly the same weight wherever the exam is taken.</p></article>
    </div>
  </div>
</section>
<section class="section bg-soft">
  <div class="container">
    <span class="eyebrow">Why Choose VLC</span>
    <h2 class="section-title sm">Why Sit Your Exam With Us?</h2>
    <div class="grid grid-4 exam-benefit-grid">
      <article class="card"><h3>Accredited &amp; Trusted</h3><p>We are a fully accredited Pearson Edexcel exam centre, so every result is officially recognised.</p></article>
      <article class="card"><h3>Built Around the Learner</h3><p>Paper or digital, on-site or at home — we fit the exam around the student, not the other way around.</p></article>
      <article class="card"><h3>A Calmer Way to Test</h3><p>For learners who find traditional exam halls stressful, our smaller, supportive setting can make all the difference.</p></article>
      <article class="card"><h3>One Trusted Team, Start to Finish</h3><p>The same team supporting a student's learning can now support them right through to certification.</p></article>
    </div>
  </div>
</section>
<section class="section">
  <div class="container exam-page-grid">
    <div>
      <span class="eyebrow">Who This Is For</span>
      <h2 class="section-title sm">A flexible route for different learners and referrers</h2>
    </div>
    <ul class="exam-audience-list">
      <li>Students currently enrolled with Virtual Learning College</li>
      <li>Learners referred to us by schools, local authorities or other agencies for exam entry</li>
      <li>Home-educated students needing accredited, recognised qualifications</li>
      <li>Anyone who needs a more flexible, supportive route to sitting a Functional Skills exam</li>
    </ul>
  </div>
</section>
<section class="section bg-soft">
  <div class="container">
    <span class="eyebrow">Simple Booking Journey</span>
    <h2 class="section-title sm">How It Works</h2>
    <div class="process-grid exam-process-grid">
      <article class="process-step"><div class="step-no"><span>Get in Touch</span><i>01</i></div><p>Contact our team to discuss which subject and level is right for the learner.</p></article>
      <article class="process-step"><div class="step-no"><span>Assessment &amp; Preparation</span><i>02</i></div><p>We help identify the correct entry level and support any exam preparation needed.</p></article>
      <article class="process-step"><div class="step-no"><span>Choose the Format</span><i>03</i></div><p>Decide between paper-based or digital, and at our centre or at home.</p></article>
      <article class="process-step"><div class="step-no"><span>Book the Exam</span><i>04</i></div><p>We confirm a date and talk through everything to expect on the day.</p></article>
      <article class="process-step"><div class="step-no"><span>Sit the Exam</span><i>05</i></div><p>The exam is delivered under full Pearson Edexcel conditions, wherever it takes place.</p></article>
      <article class="process-step"><div class="step-no"><span>Receive Your Results</span><i>06</i></div><p>Certification arrives directly from Pearson Edexcel, recognised UK-wide.</p></article>
    </div>
  </div>
</section>
<section class="quote-cta exam-booking-cta">
  <div class="container quote-panel">
    <div><span class="eyebrow">Ready to Book an Exam?</span><h2>Talk to our team about your Functional Skills exam.</h2><p>Get in touch to find out more about our Pearson Edexcel Functional Skills exams, or to arrange an exam for a student you support.</p></div>
    <div class="right"><strong>Email: {{contact_email}}<br>Main Reception: {{main_phone}}<br>Mobile: {{mobile_phone}}<br>Working Hours: {{working_hours}}</strong><button class="btn btn-primary" type="button" data-open-quick-contact>Get in Touch</button></div>
  </div>
</section>
HTML;
    }
}
