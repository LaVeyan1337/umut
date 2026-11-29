<?php
require_once __DIR__ . '/auth.php';
require_admin();
require_once __DIR__ . '/../includes/cms.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect_admin('genel', false, 'Geçersiz istek.');
}
if (!csrf_check()) {
    redirect_admin('genel', false, 'Oturum doğrulaması başarısız.');
}

$section = (string)($_POST['section'] ?? '');

/* Rich text alanlarını kaydetmeden önce izin verilen HTML ile sınırla. */
$richPostFields = [
    'hero_title','hero_subtitle','hero_about','contact_description','footer_text',
    'about_eyebrow','about_title','about_description','paragraph_content','h_title','h_text',
    'projects_eyebrow','projects_title','projects_description','p_badge','p_title','p_desc','p_award',
    'theater_eyebrow','theater_title','theater_description','td_title','td_desc','tw_title','tw_desc',
    'academic_eyebrow','academic_title','academic_description','ab_title','ab_desc','at_title','at_desc','am_title','am_desc',
    'events_eyebrow','events_title','events_description','e_title','e_desc',
    'youtube_eyebrow','youtube_title','youtube_description','yt_title'
];
$richSanitize = static function ($value): string {
    $value = (string)$value;
    // Rich editor text may arrive with literal HTML entities (e.g. &amp;nbsp;).
    // Decode at most twice, then normalize non-breaking spaces before sanitizing.
    for ($i = 0; $i < 2; $i++) {
        $decoded = html_entity_decode($value, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        if ($decoded === $value) break;
        $value = $decoded;
    }
    $value = str_replace("\xC2\xA0", ' ', $value);
    if (function_exists('sanitize_rich_html')) return sanitize_rich_html($value);
    return strip_tags($value, '<p><br><strong><b><em><i><u><s><del><ul><ol><li><blockquote><a><span><font><div><h1><h2><h3><sup><sub><hr>');
};
foreach ($richPostFields as $richField) {
    if (!array_key_exists($richField, $_POST)) continue;
    if (is_array($_POST[$richField])) {
        $_POST[$richField] = array_map($richSanitize, $_POST[$richField]);
    } else {
        $_POST[$richField] = $richSanitize($_POST[$richField]);
    }
}

$pdo = db();

class AdminFieldException extends RuntimeException {
    public string $fieldKey;
    public function __construct(string $fieldKey, string $message) {
        $this->fieldKey = $fieldKey;
        parent::__construct($message);
    }
}

function set_settings(array $map): void {
    if (!$map) return;
    $cols = array_keys($map);
    $set = implode(', ', array_map(static fn($c) => $c . ' = ?', $cols));
    $st = db()->prepare('UPDATE site_settings SET ' . $set . ' WHERE id = 1');
    $st->execute(array_values($map));
}

function lines_to_array($v): array {
    $v = (string)$v;
    $parts = preg_split('/\r\n|\r|\n/', $v);
    $out = [];
    foreach ($parts as $p) {
        $p = trim($p);
        if ($p !== '') $out[] = $p;
    }
    return $out;
}

function post_arr(string $key): array {
    $v = $_POST[$key] ?? [];
    return is_array($v) ? $v : [];
}

function jenc(array $a): string {
    return json_encode(array_values($a), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
}

function lines_json($v): string {
    return jenc(lines_to_array($v));
}

function norm_docs($raw): string {
    $arr = json_decode((string)$raw, true);
    if (!is_array($arr)) return '[]';
    $out = [];
    foreach ($arr as $d) {
        if (!is_array($d)) continue;
        $u = trim((string)($d['url'] ?? ''));
        if ($u === '') continue;
        $name = trim((string)($d['name'] ?? '')) ?: 'Belge';
        $out[] = ['name'=>$name,'url'=>$u];
    }
    return json_encode($out, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
}

function parse_links($v): string {
    $out = [];
    foreach (lines_to_array($v) as $ln) {
        $parts = explode('|', $ln, 2);
        if (count($parts) === 2) {
            $lab = trim($parts[0]);
            $url = trim($parts[1]);
        } else {
            $url = trim($parts[0]);
            $lab = $url;
        }
        if ($url === '') continue;
        $out[] = ['label' => ($lab !== '' ? $lab : $url), 'url' => $url];
    }
    return json_encode($out, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
}

function column_max_length(PDO $pdo, string $table, string $column): ?int {
    static $cache = [];
    $key = $table . '|' . $column;
    if (array_key_exists($key, $cache)) return $cache[$key];
    $st = $pdo->prepare('SELECT CHARACTER_MAXIMUM_LENGTH FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ? LIMIT 1');
    $st->execute([$table, $column]);
    $v = $st->fetchColumn();
    $cache[$key] = ($v === false || $v === null) ? null : (int)$v;
    return $cache[$key];
}

function validate_len(PDO $pdo, string $table, string $column, $value, string $fieldKey, string $label, int $row = 0): void {
    $value = (string)$value;
    if ($value === '') return;
    $max = column_max_length($pdo, $table, $column);
    if ($max === null) return;
    if (mb_strlen($value, 'UTF-8') > $max) {
        $human = $max >= 1000 ? number_format($max, 0, ',', '.') : (string)$max;
        throw new AdminFieldException($fieldKey, 'Satır ' . ($row + 1) . ' – ' . $label . ' alanı en fazla ' . $human . ' karakter olabilir.');
    }
}

function validate_settings_lengths(PDO $pdo, array $map, array $labels): void {
    foreach ($map as $column => $value) {
        validate_len($pdo, 'site_settings', $column, $value, $column, $labels[$column] ?? $column, 0);
    }
}

function any_content(array $values, array $jsonKeys = []): bool {
    foreach ($values as $k => $v) {
        if (in_array($k, $jsonKeys, true)) {
            if ((string)$v !== '[]' && trim((string)$v) !== '') return true;
        } elseif (trim((string)$v) !== '') {
            return true;
        }
    }
    return false;
}

function store_restore(string $section, array $errors = []): void {
    $_SESSION['admin_restore_form'][$section] = $_POST;
    $_SESSION['admin_restore_errors'][$section] = $errors;
}

try {
    switch ($section) {
        case 'genel':
            $map = [
                'hero_title' => trim((string)($_POST['hero_title'] ?? '')),
                'hero_subtitle' => (string)($_POST['hero_subtitle'] ?? ''),
                'hero_badges' => jenc(lines_to_array($_POST['hero_badges'] ?? '')),
                'hero_image_url' => trim((string)($_POST['hero_image_url'] ?? '')),
                'hero_photo_url' => trim((string)($_POST['hero_photo_url'] ?? '')),
                'hero_about' => (string)($_POST['hero_about'] ?? ''),
                'contact_description' => (string)($_POST['contact_description'] ?? ''),
                'email1' => trim((string)($_POST['email1'] ?? '')),
                'email2' => trim((string)($_POST['email2'] ?? '')),
                'address' => trim((string)($_POST['address'] ?? '')),
                'footer_text' => (string)($_POST['footer_text'] ?? ''),
            ];
            $pdo->beginTransaction();
            validate_settings_lengths($pdo, $map, ['hero_title'=>'Başlık','hero_subtitle'=>'Alt Başlık','hero_badges'=>'Rozetler','hero_image_url'=>'Hero görsel adresi','hero_photo_url'=>'Profil fotoğrafı adresi','hero_about'=>'Kısa Hakkında Metni','contact_description'=>'İletişim açıklaması','email1'=>'E-Posta 1','email2'=>'E-Posta 2','address'=>'Adres','footer_text'=>'Footer metni']);
            set_settings($map);
            // Contact page heading values are stored in cms_site_options so the legacy site_settings schema stays untouched.
            cms_set_option('contact_eyebrow', trim((string)($_POST['contact_eyebrow'] ?? '')));
            cms_set_option('contact_title', trim((string)($_POST['contact_title'] ?? '')));
            cms_set_option('explore_eyebrow', trim((string)($_POST['explore_eyebrow'] ?? '')));
            cms_set_option('explore_title', trim((string)($_POST['explore_title'] ?? '')));
            cms_set_option('explore_description', (string)($_POST['explore_description'] ?? ''));
            $pdo->commit();
            unset($_SESSION['admin_restore_form']['genel'], $_SESSION['admin_restore_errors']['genel']);
            redirect_admin('genel', true, 'Genel ayarlar kaydedildi.');
            break;

        case 'hakkimda':
            $map = [
                'about_eyebrow' => trim((string)($_POST['about_eyebrow'] ?? '')),
                'about_title' => trim((string)($_POST['about_title'] ?? '')),
                'about_description' => (string)($_POST['about_description'] ?? ''),
            ];
            $pdo->beginTransaction();
            validate_settings_lengths($pdo, $map, ['about_eyebrow'=>'Üst etiket','about_title'=>'Başlık','about_description'=>'Açıklama']);
            set_settings($map);
            $pdo->exec('DELETE FROM about_paragraphs');
            $contents = post_arr('paragraph_content');
            $deletes = post_arr('paragraph_delete');
            $ins = $pdo->prepare('INSERT INTO about_paragraphs (sort_order, content) VALUES (?, ?)');
            $o = 0;
            foreach ($contents as $i => $c) {
                if (!empty($deletes[$i])) continue;
                $c = (string)$c;
                if (trim($c) === '') continue;
                validate_len($pdo, 'about_paragraphs', 'content', $c, 'paragraph_content['.$i.']', 'Paragraf', $i);
                $ins->execute([$o++, $c]);
            }
            $pdo->exec('DELETE FROM highlights');
            $hi = post_arr('h_icon'); $ht = post_arr('h_title'); $hx = post_arr('h_text'); $him = post_arr('h_images'); $hd = post_arr('h_delete');
            $insH = $pdo->prepare('INSERT INTO highlights (sort_order, icon, title, text, images) VALUES (?, ?, ?, ?, ?)');
            $o = 0;
            $count = max(count($hi), count($ht), count($hx), count($him), count($hd));
            for ($i=0; $i<$count; $i++) {
                if (!empty($hd[$i])) continue;
                $icon = trim((string)($hi[$i] ?? 'BookOpen')) ?: 'BookOpen';
                $title = trim((string)($ht[$i] ?? ''));
                $text = (string)($hx[$i] ?? '');
                $images = lines_json($him[$i] ?? '');
                if (!any_content([$title,$text,$images], [2])) continue;
                validate_len($pdo,'highlights','icon',$icon,'h_icon['.$i.']','İkon',$i);
                validate_len($pdo,'highlights','title',$title,'h_title['.$i.']','Başlık',$i);
                validate_len($pdo,'highlights','text',$text,'h_text['.$i.']','Metin',$i);
                validate_len($pdo,'highlights','images',$images,'h_images['.$i.']','Görseller',$i);
                $insH->execute([$o++,$icon,$title,$text,$images]);
            }
            $pdo->commit();
            unset($_SESSION['admin_restore_form']['hakkimda'], $_SESSION['admin_restore_errors']['hakkimda']);
            redirect_admin('hakkimda', true, 'Hakkımda bölümü kaydedildi.');
            break;

        case 'radyo':
            $map = [
                'projects_eyebrow' => trim((string)($_POST['projects_eyebrow'] ?? '')),
                'projects_title' => trim((string)($_POST['projects_title'] ?? '')),
                'projects_description' => (string)($_POST['projects_description'] ?? ''),
            ];
            $pdo->beginTransaction();
            validate_settings_lengths($pdo,$map,['projects_eyebrow'=>'Üst etiket','projects_title'=>'Başlık','projects_description'=>'Açıklama']);
            set_settings($map);
            $pb=post_arr('p_badge'); $pt=post_arr('p_title'); $pd=post_arr('p_desc'); $pi=post_arr('p_image'); $pa=post_arr('p_award'); $pl=post_arr('p_locations'); $pimg=post_arr('p_images'); $pvid=post_arr('p_videos'); $pdocs=post_arr('p_documents'); $pdel=post_arr('p_delete');
            $pdo->exec('DELETE FROM projects');
            $ins=$pdo->prepare('INSERT INTO projects (sort_order,badge,title,description,image_url,award,locations,images,videos,documents) VALUES (?,?,?,?,?,?,?,?,?,?)');
            $count=max(count($pb),count($pt),count($pd),count($pi),count($pa),count($pl),count($pimg),count($pvid),count($pdocs),count($pdel));
            $o=0;
            for($i=0;$i<$count;$i++){
                if(!empty($pdel[$i])) continue;
                $badge=trim((string)($pb[$i]??'')); $title=trim((string)($pt[$i]??'')); $desc=(string)($pd[$i]??''); $image=trim((string)($pi[$i]??'')); $award=trim((string)($pa[$i]??'')); $locations=lines_json($pl[$i]??''); $images=lines_json($pimg[$i]??''); $videos=lines_json($pvid[$i]??''); $documents=norm_docs($pdocs[$i]??'[]');
                if(!any_content([$title,$desc,$image,$award,$locations,$images,$videos,$documents],[4,5,6,7])) continue;
                validate_len($pdo,'projects','badge',$badge,'p_badge['.$i.']','Rozet',$i); validate_len($pdo,'projects','title',$title,'p_title['.$i.']','Başlık',$i); validate_len($pdo,'projects','description',$desc,'p_desc['.$i.']','Açıklama',$i); validate_len($pdo,'projects','image_url',$image,'p_image['.$i.']','Ana görsel',$i); validate_len($pdo,'projects','award',$award,'p_award['.$i.']','Ödül',$i); validate_len($pdo,'projects','locations',$locations,'p_locations['.$i.']','Yayın noktaları',$i); validate_len($pdo,'projects','images',$images,'p_images['.$i.']','Ek görseller',$i); validate_len($pdo,'projects','videos',$videos,'p_videos['.$i.']','Videolar',$i); validate_len($pdo,'projects','documents',$documents,'p_documents['.$i.']','Belgeler',$i);
                $ins->execute([$o++,$badge?:'Radyo Programı',$title,$desc,$image,$award!==''?$award:null,$locations,$images,$videos,$documents]);
            }
            $pdo->commit(); unset($_SESSION['admin_restore_form']['radyo'],$_SESSION['admin_restore_errors']['radyo']); redirect_admin('radyo',true,'Radyo programları kaydedildi.');
            break;

        case 'tiyatro':
            $map=['theater_eyebrow'=>trim((string)($_POST['theater_eyebrow']??'')),'theater_title'=>trim((string)($_POST['theater_title']??'')),'theater_description'=>(string)($_POST['theater_description']??'')];
            $pdo->beginTransaction(); validate_settings_lengths($pdo,$map,['theater_eyebrow'=>'Üst etiket','theater_title'=>'Başlık','theater_description'=>'Açıklama']); set_settings($map); $pdo->exec('DELETE FROM theater_works');
            $ins=$pdo->prepare('INSERT INTO theater_works (sort_order,kind,title,description,images,videos,documents) VALUES (?,?,?,?,?,?,?)');
            $tdt=post_arr('td_title');$tdd=post_arr('td_desc');$tdi=post_arr('td_images');$tdv=post_arr('td_videos');$tddel=post_arr('td_delete');$twtitle=post_arr('tw_title');$twdesc=post_arr('tw_desc');$twimg=post_arr('tw_images');$twdoc=post_arr('tw_documents');$twdel=post_arr('tw_delete');
            $count=max(count($tdt),count($tdd),count($tdi),count($tdv),count($tddel)); $o=0; for($i=0;$i<$count;$i++){if(!empty($tddel[$i]))continue;$title=trim((string)($tdt[$i]??''));$desc=(string)($tdd[$i]??'');$images=lines_json($tdi[$i]??'');$videos=lines_json($tdv[$i]??'');if(!any_content([$title,$desc,$images,$videos],[2,3]))continue;validate_len($pdo,'theater_works','title',$title,'td_title['.$i.']','Oyun adı',$i);validate_len($pdo,'theater_works','description',$desc,'td_desc['.$i.']','Açıklama',$i);validate_len($pdo,'theater_works','images',$images,'td_images['.$i.']','Görseller',$i);validate_len($pdo,'theater_works','videos',$videos,'td_videos['.$i.']','Videolar',$i);$ins->execute([$o++,'directed',$title,$desc,$images,$videos,'[]']);}
            $count=max(count($twtitle),count($twdesc),count($twimg),count($twdoc),count($twdel)); $o=0; for($i=0;$i<$count;$i++){if(!empty($twdel[$i]))continue;$title=trim((string)($twtitle[$i]??''));$desc=(string)($twdesc[$i]??'');$images=lines_json($twimg[$i]??'');$docs=norm_docs($twdoc[$i]??'[]');if(!any_content([$title,$desc,$images,$docs],[2,3]))continue;validate_len($pdo,'theater_works','title',$title,'tw_title['.$i.']','Oyun adı',$i);validate_len($pdo,'theater_works','description',$desc,'tw_desc['.$i.']','Açıklama',$i);validate_len($pdo,'theater_works','images',$images,'tw_images['.$i.']','Görseller',$i);validate_len($pdo,'theater_works','documents',$docs,'tw_documents['.$i.']','Oyun metni',$i);$ins->execute([$o++,'written',$title,$desc,$images,'[]',$docs]);}
            $pdo->commit(); unset($_SESSION['admin_restore_form']['tiyatro'],$_SESSION['admin_restore_errors']['tiyatro']); redirect_admin('tiyatro',true,'Tiyatro çalışmaları kaydedildi.');
            break;

        case 'akademik':
            $map=['academic_eyebrow'=>trim((string)($_POST['academic_eyebrow']??'')),'academic_title'=>trim((string)($_POST['academic_title']??'')),'academic_description'=>(string)($_POST['academic_description']??'')];
            $pdo->beginTransaction(); validate_settings_lengths($pdo,$map,['academic_eyebrow'=>'Üst etiket','academic_title'=>'Başlık','academic_description'=>'Açıklama']); set_settings($map); $pdo->exec('DELETE FROM academic_works');
            $ins=$pdo->prepare('INSERT INTO academic_works (sort_order,kind,title,description,images,links,documents) VALUES (?,?,?,?,?,?,?)');
            foreach(['book'=>'ab','thesis'=>'at','article'=>'am'] as $kind=>$pref){$gt=post_arr($pref.'_title');$gd=post_arr($pref.'_desc');$gi=post_arr($pref.'_images');$gl=post_arr($pref.'_links');$gdoc=post_arr($pref.'_documents');$gdel=post_arr($pref.'_delete');$count=max(count($gt),count($gd),count($gi),count($gl),count($gdoc),count($gdel));$o=0;for($i=0;$i<$count;$i++){if(!empty($gdel[$i]))continue;$title=trim((string)($gt[$i]??''));$desc=(string)($gd[$i]??'');$images=lines_json($gi[$i]??'');$links=parse_links($gl[$i]??'');$docs=norm_docs($gdoc[$i]??'[]');if(!any_content([$title,$desc,$images,$links,$docs],[2,3,4]))continue;validate_len($pdo,'academic_works','title',$title,$pref.'_title['.$i.']','Başlık',$i);validate_len($pdo,'academic_works','description',$desc,$pref.'_desc['.$i.']','Metin',$i);validate_len($pdo,'academic_works','images',$images,$pref.'_images['.$i.']','Görseller',$i);validate_len($pdo,'academic_works','links',$links,$pref.'_links['.$i.']','Bağlantılar',$i);validate_len($pdo,'academic_works','documents',$docs,$pref.'_documents['.$i.']','Belgeler',$i);$ins->execute([$o++,$kind,$title,$desc,$images,$links,$docs]);}}
            $pdo->commit(); unset($_SESSION['admin_restore_form']['akademik'],$_SESSION['admin_restore_errors']['akademik']); redirect_admin('akademik',true,'Akademik çalışmalar kaydedildi.');
            break;

        case 'etkinlikler':
            $eventsEyebrow=(string)($_POST['events_eyebrow']??'');
            $eventsTitle=(string)($_POST['events_title']??'');
            $eventsDescription=(string)($_POST['events_description']??'');
            if (rich_text_plain($eventsEyebrow) === '') $eventsEyebrow = '';
            if (rich_text_plain($eventsTitle) === '') $eventsTitle = '';
            if (rich_text_plain($eventsDescription) === '') $eventsDescription = '';
            $map=['events_enabled'=>!empty($_POST['events_enabled'])?1:0,'events_eyebrow'=>$eventsEyebrow,'events_title'=>$eventsTitle,'events_description'=>$eventsDescription];
            $pdo->beginTransaction();
            validate_settings_lengths($pdo,$map,['events_eyebrow'=>'Üst etiket','events_title'=>'Başlık','events_description'=>'Açıklama']);
            set_settings($map);

            // Store editable visible names separately; preserve canonical events.type values.
            $categoryDefaults = certificate_award_categories();
            $categoryInput = $_POST['award_category_labels'] ?? [];
            if (is_array($categoryInput)) {
                foreach ($categoryDefaults as $categoryKey => $defaultLabel) {
                    if (!array_key_exists($categoryKey, $categoryInput)) continue;
                    $label = trim(strip_tags((string)$categoryInput[$categoryKey]));
                    if ($label === '') $label = $defaultLabel;
                    if (mb_strlen($label, 'UTF-8') > 100) {
                        throw new AdminFieldException('award_category_labels['.$categoryKey.']', 'Kategori adı en fazla 100 karakter olabilir.');
                    }
                    cms_set_option('award_category_'.$categoryKey, $label);
                }
            }

            $pdo->exec('DELETE FROM events');
            $et=post_arr('e_type');$eti=post_arr('e_title');$ed=post_arr('e_desc');$edt=post_arr('e_date');$el=post_arr('e_location');$ei=post_arr('e_image');$eimg=post_arr('e_images');$edel=post_arr('e_delete');
            $ins=$pdo->prepare('INSERT INTO events (sort_order,type,title,description,date_text,location,image_url,images) VALUES (?,?,?,?,?,?,?,?)');
            $count=max(count($et),count($eti),count($ed),count($edt),count($el),count($ei),count($eimg),count($edel));$o=0;
            for($i=0;$i<$count;$i++){
                if(!empty($edel[$i]))continue;
                $rawType=trim((string)($et[$i]??''));
                $type=in_array($rawType,array_values($categoryDefaults),true)?$rawType:certificate_award_category($rawType);
                $title=trim((string)($eti[$i]??''));$desc=(string)($ed[$i]??'');$date=trim((string)($edt[$i]??''));$loc=trim((string)($el[$i]??''));$image=trim((string)($ei[$i]??''));$images=lines_json($eimg[$i]??'');
                if(!any_content([$title,$desc,$date,$loc,$image,$images],[5]))continue;
                validate_len($pdo,'events','type',$type,'e_type['.$i.']','Tür',$i);validate_len($pdo,'events','title',$title,'e_title['.$i.']','Başlık',$i);validate_len($pdo,'events','description',$desc,'e_desc['.$i.']','Açıklama',$i);validate_len($pdo,'events','date_text',$date,'e_date['.$i.']','Tarih',$i);validate_len($pdo,'events','location',$loc,'e_location['.$i.']','Konum',$i);validate_len($pdo,'events','image_url',$image,'e_image['.$i.']','Ana görsel',$i);validate_len($pdo,'events','images',$images,'e_images['.$i.']','Ek görseller',$i);
                $ins->execute([$o++,$type,$title,$desc,$date,$loc,$image,$images]);
            }
            $pdo->commit(); unset($_SESSION['admin_restore_form']['etkinlikler'],$_SESSION['admin_restore_errors']['etkinlikler']); redirect_admin('etkinlikler',true,'Sertifika ve Ödüller kaydedildi.');
            break;

        case 'youtube':
            $map=['youtube_enabled'=>!empty($_POST['youtube_enabled'])?1:0,'youtube_channel_url'=>trim((string)($_POST['youtube_channel_url']??'')),'youtube_eyebrow'=>trim((string)($_POST['youtube_eyebrow']??'')),'youtube_title'=>trim((string)($_POST['youtube_title']??'')),'youtube_description'=>(string)($_POST['youtube_description']??'')];
            $pdo->beginTransaction(); validate_settings_lengths($pdo,$map,['youtube_channel_url'=>'Kanal adresi','youtube_eyebrow'=>'Üst etiket','youtube_title'=>'Başlık','youtube_description'=>'Açıklama']); set_settings($map); $pdo->exec('DELETE FROM youtube_videos');
            $urls=post_arr('yt_url');$titles=post_arr('yt_title');$deletes=post_arr('yt_delete');$count=max(count($urls),count($titles),count($deletes));$ins=$pdo->prepare('INSERT INTO youtube_videos (sort_order,url,title) VALUES (?,?,?)');$o=0;for($i=0;$i<$count;$i++){if(!empty($deletes[$i]))continue;$url=trim((string)($urls[$i]??''));$title=trim((string)($titles[$i]??''));if($url===''&&$title==='')continue;validate_len($pdo,'youtube_videos','url',$url,'yt_url['.$i.']','Video URL',$i);validate_len($pdo,'youtube_videos','title',$title,'yt_title['.$i.']','Video başlığı',$i);if($url==='')throw new AdminFieldException('yt_url['.$i.']','Satır '.($i+1).' – Video URL alanı boş bırakılamaz.');$ins->execute([$o++,$url,$title]);}
            $pdo->commit(); unset($_SESSION['admin_restore_form']['youtube'],$_SESSION['admin_restore_errors']['youtube']); redirect_admin('youtube',true,'YouTube ayarları kaydedildi.');
            break;

        case 'account':
            $cur=(string)($_POST['current_password']??'');$new=(string)($_POST['new_password']??'');$rep=(string)($_POST['confirm_password']??'');$me=current_admin();$st=$pdo->prepare('SELECT * FROM users WHERE id=? LIMIT 1');$st->execute([$me['id']]);$u=$st->fetch();if(!$u||!password_verify($cur,$u['password']))redirect_admin('hesap',false,'Mevcut şifre hatalı.');if(strlen($new)<12)redirect_admin('hesap',false,'Yeni şifre en az 12 karakter olmalı.');if($new!==$rep)redirect_admin('hesap',false,'Yeni şifreler eşleşmiyor.');$hash=password_hash($new,PASSWORD_DEFAULT);$up=$pdo->prepare('UPDATE users SET password=? WHERE id=?');$up->execute([$hash,$me['id']]);redirect_admin('hesap',true,'Şifreniz güncellendi.');
            break;

        default:
            redirect_admin('genel',false,'Bilinmeyen bölüm.');
    }
} catch (Throwable $ex) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    $errors = [];
    if ($ex instanceof AdminFieldException) {
        $errors[$ex->fieldKey] = $ex->getMessage();
        $msg = $ex->getMessage();
    } else {
        $msg = 'Kaydetme hatası: ' . $ex->getMessage();
    }
    if ($section !== '') store_restore($section, $errors);
    redirect_admin($section ?: 'genel', false, $msg);
}
