<?php
require_once __DIR__ . '/auth.php';
require_admin();
require_once __DIR__ . '/layout.php';
require_once __DIR__ . '/../includes/cms.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

if (!function_exists('certificate_awards_setting')) {
    function certificate_awards_setting(array $settings, string $key): string {
        return trim((string)($settings[$key] ?? ''));
    }
}

$s          = getSettings();
$paragraphs = getAboutParagraphs();
$highlights = getHighlights();
$projects   = getProjects();
$events     = getEvents();
$tDirected  = getTheaterWorks('directed');
$tWritten   = getTheaterWorks('written');
$aBook      = getAcademicWorks('book');
$aThesis    = getAcademicWorks('thesis');
$aArticle   = getAcademicWorks('article');
$ytVideos   = getYoutubeVideos();
$me         = current_admin();

$activeTab = isset($_GET['tab']) ? preg_replace('/[^a-z_]/', '', (string)$_GET['tab']) : 'genel';
$validTabs = ['genel','hakkimda','radyo','tiyatro','akademik','etkinlikler','youtube','hesap'];
if (!in_array($activeTab, $validTabs, true)) {
    $activeTab = 'genel';
}

$flashOk  = isset($_GET['ok']);
$flashErr = isset($_GET['err']);
$flashMsg = isset($_GET['msg']) ? (string)$_GET['msg'] : '';

$radioErrors = [];
$sectionRestore = $_SESSION['admin_restore_form'][$activeTab] ?? null;
$sectionErrors = $_SESSION['admin_restore_errors'][$activeTab] ?? [];

function admin_lines_array($value): array {
    if (is_array($value)) {
        return array_values(array_filter(array_map(static fn($v) => trim((string)$v), $value), static fn($v) => $v !== ''));
    }
    $parts = preg_split('/\r\n|\r|\n/', (string)$value);
    $out = [];
    foreach ($parts as $p) {
        $p = trim($p);
        if ($p !== '') $out[] = $p;
    }
    return $out;
}

function admin_lines_json($value): string {
    return json_encode(admin_lines_array($value), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
}

function admin_restore_settings(array $settings, array $post, array $fields): array {
    foreach ($fields as $field) {
        if (array_key_exists($field, $post)) {
            $settings[$field] = $post[$field];
        }
    }
    return $settings;
}

function radio_rows_from_post(array $f): array {
    $keys = ['p_badge','p_title','p_desc','p_image','p_award','p_locations','p_images','p_videos','p_documents','p_delete'];
    $count = 0;
    foreach ($keys as $key) {
        if (isset($f[$key]) && is_array($f[$key])) {
            $count = max($count, count($f[$key]));
        }
    }
    $rows = [];
    for ($i = 0; $i < $count; $i++) {
        $rows[] = [
            'badge'       => (string)($f['p_badge'][$i] ?? ''),
            'title'       => (string)($f['p_title'][$i] ?? ''),
            'description' => (string)($f['p_desc'][$i] ?? ''),
            'image_url'   => (string)($f['p_image'][$i] ?? ''),
            'award'       => (string)($f['p_award'][$i] ?? ''),
            'locations'   => admin_lines_json($f['p_locations'][$i] ?? ''),
            'images'      => admin_lines_json($f['p_images'][$i] ?? ''),
            'videos'      => admin_lines_json($f['p_videos'][$i] ?? ''),
            'documents'   => (string)($f['p_documents'][$i] ?? '[]'),
            'deleted'     => !empty($f['p_delete'][$i]),
        ];
    }
    return $rows;
}

function paragraph_rows_from_post(array $f): array {
    $contents = is_array($f['paragraph_content'] ?? null) ? $f['paragraph_content'] : [];
    $deletes = is_array($f['paragraph_delete'] ?? null) ? $f['paragraph_delete'] : [];
    $rows = [];
    foreach ($contents as $i => $v) {
        $rows[] = [
            'content' => (string)$v,
            'deleted' => !empty($deletes[$i]),
        ];
    }
    return $rows;
}

function highlight_rows_from_post(array $f): array {
    $fields = ['h_icon','h_title','h_text','h_images','h_delete'];
    $count = 0;
    foreach ($fields as $key) {
        if (isset($f[$key]) && is_array($f[$key])) $count = max($count, count($f[$key]));
    }
    $rows = [];
    for ($i=0; $i<$count; $i++) {
        $rows[] = [
            'icon' => (string)($f['h_icon'][$i] ?? 'BookOpen'),
            'title' => (string)($f['h_title'][$i] ?? ''),
            'text' => (string)($f['h_text'][$i] ?? ''),
            'images' => admin_lines_json($f['h_images'][$i] ?? ''),
            'deleted' => !empty($f['h_delete'][$i]),
        ];
    }
    return $rows;
}

function theater_rows_from_post(array $f, string $prefix, bool $documents = false): array {
    $fields = $documents
        ? [$prefix.'_title', $prefix.'_desc', $prefix.'_images', $prefix.'_documents', $prefix.'_delete']
        : [$prefix.'_title', $prefix.'_desc', $prefix.'_images', $prefix.'_videos', $prefix.'_delete'];
    $count = 0;
    foreach ($fields as $key) {
        if (isset($f[$key]) && is_array($f[$key])) $count = max($count, count($f[$key]));
    }
    $rows = [];
    for ($i=0; $i<$count; $i++) {
        $row = [
            'title' => (string)($f[$prefix.'_title'][$i] ?? ''),
            'description' => (string)($f[$prefix.'_desc'][$i] ?? ''),
            'images' => admin_lines_json($f[$prefix.'_images'][$i] ?? ''),
            'deleted' => !empty($f[$prefix.'_delete'][$i]),
        ];
        if ($documents) {
            $row['documents'] = (string)($f[$prefix.'_documents'][$i] ?? '[]');
        } else {
            $row['videos'] = admin_lines_json($f[$prefix.'_videos'][$i] ?? '');
        }
        $rows[] = $row;
    }
    return $rows;
}

function academic_rows_from_post(array $f, string $prefix): array {
    $fields = [$prefix.'_title', $prefix.'_desc', $prefix.'_images', $prefix.'_links', $prefix.'_documents', $prefix.'_delete'];
    $count = 0;
    foreach ($fields as $key) {
        if (isset($f[$key]) && is_array($f[$key])) $count = max($count, count($f[$key]));
    }
    $rows = [];
    for ($i=0; $i<$count; $i++) {
        $rows[] = [
            'title' => (string)($f[$prefix.'_title'][$i] ?? ''),
            'description' => (string)($f[$prefix.'_desc'][$i] ?? ''),
            'images' => admin_lines_json($f[$prefix.'_images'][$i] ?? ''),
            'links' => (string)($f[$prefix.'_links'][$i] ?? '[]'),
            'documents' => (string)($f[$prefix.'_documents'][$i] ?? '[]'),
            'deleted' => !empty($f[$prefix.'_delete'][$i]),
        ];
    }
    return $rows;
}

function event_rows_from_post(array $f): array {
    $fields = ['e_type','e_title','e_desc','e_date','e_location','e_image','e_images','e_delete'];
    $count = 0;
    foreach ($fields as $key) {
        if (isset($f[$key]) && is_array($f[$key])) $count = max($count, count($f[$key]));
    }
    $rows = [];
    for ($i=0; $i<$count; $i++) {
        $rows[] = [
            'type' => (string)($f['e_type'][$i] ?? 'Etkinlik'),
            'title' => (string)($f['e_title'][$i] ?? ''),
            'description' => (string)($f['e_desc'][$i] ?? ''),
            'date_text' => (string)($f['e_date'][$i] ?? ''),
            'location' => (string)($f['e_location'][$i] ?? ''),
            'image_url' => (string)($f['e_image'][$i] ?? ''),
            'images' => admin_lines_json($f['e_images'][$i] ?? ''),
            'deleted' => !empty($f['e_delete'][$i]),
        ];
    }
    return $rows;
}

function youtube_rows_from_post(array $f): array {
    $urls = is_array($f['yt_url'] ?? null) ? $f['yt_url'] : [];
    $titles = is_array($f['yt_title'] ?? null) ? $f['yt_title'] : [];
    $deletes = is_array($f['yt_delete'] ?? null) ? $f['yt_delete'] : [];
    $count = max(count($urls), count($titles), count($deletes));
    $rows = [];
    for ($i=0; $i<$count; $i++) {
        $rows[] = [
            'url' => (string)($urls[$i] ?? ''),
            'title' => (string)($titles[$i] ?? ''),
            'deleted' => !empty($deletes[$i]),
        ];
    }
    return $rows;
}

function field_error_class(array $errors, string $key): string {
    return isset($errors[$key]) ? ' field-error' : '';
}

function field_error_message(array $errors, string $key): string {
    if (!isset($errors[$key])) return '';
    return '<div class="field-error-msg">' . e($errors[$key]) . '</div>';
}

if (is_array($sectionRestore)) {
    switch ($activeTab) {
        case 'genel':
            $s = admin_restore_settings($s, $sectionRestore, [
                'hero_title','hero_subtitle','hero_badges','hero_image_url','hero_photo_url','hero_about',
                'contact_description','email1','email2','address','footer_text'
            ]);
            break;
        case 'hakkimda':
            $s = admin_restore_settings($s, $sectionRestore, ['about_eyebrow','about_title','about_description']);
            $paragraphs = paragraph_rows_from_post($sectionRestore);
            $highlights = highlight_rows_from_post($sectionRestore);
            break;
        case 'radyo':
            $s = admin_restore_settings($s, $sectionRestore, ['projects_eyebrow','projects_title','projects_description']);
            $projects = radio_rows_from_post($sectionRestore);
            $radioErrors = $sectionErrors;
            break;
        case 'tiyatro':
            $s = admin_restore_settings($s, $sectionRestore, ['theater_eyebrow','theater_title','theater_description']);
            $tDirected = theater_rows_from_post($sectionRestore, 'td', false);
            $tWritten = theater_rows_from_post($sectionRestore, 'tw', true);
            break;
        case 'akademik':
            $s = admin_restore_settings($s, $sectionRestore, ['academic_eyebrow','academic_title','academic_description']);
            $aBook = academic_rows_from_post($sectionRestore, 'ab');
            $aThesis = academic_rows_from_post($sectionRestore, 'at');
            $aArticle = academic_rows_from_post($sectionRestore, 'am');
            break;
        case 'etkinlikler':
            $s = admin_restore_settings($s, $sectionRestore, ['events_enabled','events_eyebrow','events_title','events_description']);
            $events = event_rows_from_post($sectionRestore);
            break;
        case 'youtube':
            $s = admin_restore_settings($s, $sectionRestore, ['youtube_enabled','youtube_channel_url','youtube_eyebrow','youtube_title','youtube_description','youtube_count']);
            $ytVideos = youtube_rows_from_post($sectionRestore);
            break;
    }

    unset(
        $_SESSION['admin_restore_form'][$activeTab],
        $_SESSION['admin_restore_errors'][$activeTab]
    );
}

$awardCategoryDefaults = certificate_award_categories();
$awardCategories = cms_certificate_award_categories();
// Keep user-entered values visible if a validation error sends the form back.
if ($activeTab === 'etkinlikler' && is_array($sectionRestore) && is_array($sectionRestore['award_category_labels'] ?? null)) {
    foreach ($awardCategoryDefaults as $key => $defaultLabel) {
        $restored = trim((string)($sectionRestore['award_category_labels'][$key] ?? ''));
        if ($restored !== '') $awardCategories[$key] = $restored;
    }
}
$awardEventGroups = array_fill_keys(array_values($awardCategoryDefaults), []);
foreach ($events as $awardEvent) {
    if (!empty($awardEvent['deleted'])) continue;
    $awardCategory = certificate_award_category((string)($awardEvent['type'] ?? ''));
    $awardEvent['type'] = $awardCategory;
    $awardEventGroups[$awardCategory][] = $awardEvent;
}

$EXTRA = 0;
$ICON_OPTS = ['BookOpen','GraduationCap','Mic','Radio','Award','Star','Users','User','Briefcase','Newspaper','Theater','Drama','PenLine','Music','PenTool','Camera','Heart','Sparkles','Calendar','CalendarDays','Mail','MapPin','Eye','Shield','Tag'];

function icon_options(array $opts, string $sel): string {
    $h = '';
    foreach ($opts as $o) {
        $h .= '<option value="' . e($o) . '"' . ($o === $sel ? ' selected' : '') . '>' . e($o) . '</option>';
    }
    return $h;
}

function csrf_field(): string {
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

function image_upload_field(string $label, string $name, string $value): string {
    $v = e($value);
    $h  = '<div class="form-row" data-upload>';
    $h .= '<div class="asset-field-head"><label class="fld-label">' . e($label) . '</label><span class="asset-kind">Görsel</span></div>';
    $h .= '<div class="asset-field-body">';
    $h .= '<div class="asset-preview">';
    $h .= '<img data-upload-preview data-admin-image-viewer src="' . $v . '" alt="önizleme"' . ($value !== '' ? '' : ' hidden') . '>';
    if ($value === '') $h .= '<span class="asset-preview-empty">Önizleme</span>';
    $h .= '</div><div class="asset-input-stack">';
    $h .= '<input class="fld" name="' . e($name) . '" value="' . $v . '" placeholder="Görsel adresi veya yükleyin" data-upload-target>';
    $h .= '<label class="upload-btn asset-upload">Bilgisayardan yükle<input type="file" accept="image/*" hidden data-upload-input></label>';
    $h .= '<span class="upload-status asset-status" data-upload-status></span>';
    $h .= '</div></div></div>';
    return $h;
}

function images_field(string $label, string $name, $value): string {
    $lines = is_array($value) ? $value : jarr($value);
    $txt = e(implode("\n", array_map('strval', $lines)));
    $h  = '<div class="form-row" data-append>';
    $h .= '<div class="asset-field-head"><label class="fld-label">' . e($label) . '</label><span class="asset-kind">Görseller</span></div>';
    $h .= '<div class="asset-field-body">';
    $h .= '<textarea class="fld" name="' . e($name) . '" placeholder="Her satıra bir görsel adresi" data-append-target>' . $txt . '</textarea>';
    $h .= '<div class="asset-upload-row"><label class="upload-btn asset-upload">Görsel ekle<input type="file" accept="image/*" hidden data-append-input></label><span class="upload-status asset-status" data-append-status></span></div>';
    $h .= '</div></div>';
    return $h;
}

function lines_field(string $label, string $name, $value, string $placeholder = ''): string {
    $lines = is_array($value) ? $value : jarr($value);
    $txt = e(implode("\n", array_map('strval', $lines)));
    return '<div class="form-row resource-field"><label class="fld-label">' . e($label) . '</label><textarea class="fld" name="' . e($name) . '" placeholder="' . e($placeholder) . '">' . $txt . '</textarea></div>';
}

function links_field(string $label, string $name, $value): string {
    $arr = is_array($value) ? $value : jarr($value);
    $lines = [];
    foreach ($arr as $l) {
        if (!is_array($l)) continue;
        $lab = trim((string)($l['label'] ?? ''));
        $url = trim((string)($l['url'] ?? ''));
        if ($url === '') continue;
        $lines[] = ($lab !== '' && $lab !== $url) ? ($lab . ' | ' . $url) : $url;
    }
    return '<div class="form-row resource-field"><label class="fld-label">' . e($label) . '</label><textarea class="fld" name="' . e($name) . '" placeholder="Etiket | https://... (her satıra bir tane)">' . e(implode("\n", $lines)) . '</textarea></div>';
}

function docs_upload_field(string $name, string $jsonValue, string $label = 'Makaleler ve Belgeler (PDF / Word)'): string {
    $j = e($jsonValue !== '' ? $jsonValue : '[]');
    $h  = '<div class="form-row" data-docs>';
    $h .= '<div class="asset-field-head"><label class="fld-label">' . e($label) . '</label><span class="asset-kind">Belgeler</span></div>';
    $h .= '<input type="hidden" name="' . e($name) . '" value="' . $j . '" data-docs-json>';
    $h .= '<div class="docs-list" data-docs-list></div>';
    $h .= '<div class="asset-upload-row"><label class="upload-btn asset-upload">Belge ekle<input type="file" accept=".pdf,.doc,.docx" hidden data-docs-input></label><span class="upload-status asset-status" data-docs-status></span></div>';
    $h .= '</div>';
    return $h;
}

function item_delete_header(string $title, bool $existing = true): string {
    return '<div class="managed-card-header"><strong>' . e($title) . '</strong><button type="button" class="btn managed-delete" data-existing="' . ($existing ? '1' : '0') . '">' . ($existing ? 'Sil' : 'Taslağı Kaldır') . '</button></div>';
}
function youtube_preview(string $url): string {
    $vid = extractYoutubeId($url);
    if ($vid === '') {
        return '<div class="yt-admin-preview yt-preview-empty" data-yt-preview><div class="yt-preview-placeholder">' . icon('Youtube') . '<span>Video bağlantısını girin</span><small>Önizleme burada görünecek</small></div></div>';
    }
    $thumb = e(youtube_thumb($vid));
    return '<div class="yt-admin-preview" data-yt-preview data-video-id="' . e($vid) . '">' .
           '<img src="' . $thumb . '" alt="YouTube önizleme" loading="lazy">' .
           '<button type="button" class="yt-admin-play" data-yt-preview-open data-video-id="' . e($vid) . '">' . icon('Play') . '<span>Önizle</span></button>' .
           '</div>';
}

$tok = csrf_token();
$tabTitles = ['genel'=>'Ana Sayfa & Genel','hakkimda'=>'Hakkımda','radyo'=>'Radyo Programları','tiyatro'=>'Tiyatro Çalışmaları','akademik'=>'Akademik Çalışmalar','etkinlikler'=>'Teşekkür ve Takdir Belgeleri','youtube'=>'YouTube','hesap'=>'Hesap & Güvenlik'];
$tabMenuPaths = ['genel'=>'index.php','hakkimda'=>'hakkimda.php','radyo'=>'radyo-programlari.php','tiyatro'=>'tiyatro-calismalari.php','akademik'=>'akademik-calismalar.php','etkinlikler'=>'etkinlikler.php'];
foreach ($tabMenuPaths as $tabKey => $publicPath) {
    $tabTitles[$tabKey] = cp_public_page_label($publicPath, $tabTitles[$tabKey]);
}
$tabNav = ['genel'=>'home','hakkimda'=>'about','radyo'=>'radio','tiyatro'=>'theater','akademik'=>'academic','etkinlikler'=>'awards','youtube'=>'youtube','hesap'=>'account'];
cp_layout_start($tabTitles[$activeTab] ?? 'İçerik Yönetimi', $tabNav[$activeTab] ?? 'home', 'Mevcut sayfaların içeriklerini ve yayın bölümlerini buradan yönetin.');
?>
<link rel="stylesheet" href="<?php echo e(url('assets/css/style.css')); ?>?v=20261129-glass-v32">
<style>
    .field-error{border-color:#ef4444!important;box-shadow:0 0 0 3px rgba(37,99,235,.10)!important}
    .field-error-msg{margin-top:7px;color:#b42318;font-size:13px;font-weight:600;line-height:1.4}

    /* Mevcut yönetim paneli tasarım dili */
    .admin-body .managed-card-header{display:flex;align-items:center;justify-content:space-between;gap:14px;margin-bottom:15px;padding:0 0 12px;border-bottom:1px solid #e2e7ef}
    .admin-body .managed-card-header strong{display:block;min-width:0;color:#1f2937;font-size:.88rem;line-height:1.3;font-weight:700}
    .admin-body .managed-delete{display:inline-flex!important;align-items:center;justify-content:center;flex:0 0 auto;min-height:34px;padding:7px 12px!important;border:1px solid #f0a4a4!important;border-radius:7px!important;color:#b42318!important;background:#fff!important;font-size:.74rem!important;font-weight:700!important;line-height:1!important;box-shadow:none!important;white-space:nowrap}
    .admin-body .managed-delete:hover{background:#fff1f0!important;border-color:#e58d8d!important;color:#9f1c13!important;transform:none!important}
    .admin-body .managed-add{display:flex;justify-content:center;margin:14px 0 8px;padding-top:16px;border-top:1px dashed #d4dae4}
    .dynamic-placeholder{display:none}

    /* Word benzeri metin alanı - mevcut fld/btn görünümüne uyumlu */
    .rich-editor-wrap{width:100%;margin:0}
    .rich-editor-toolbar{display:flex;align-items:center;flex-wrap:wrap;gap:5px;padding:8px;background:#f8fafc;border:1px solid #d8dee9;border-bottom:0;border-radius:8px 8px 0 0}
    .rich-editor-toolbar button,.rich-editor-toolbar select,.rich-editor-toolbar input[type="color"]{appearance:none;font:600 12px/1 inherit;color:#344054;background:#fff;border:1px solid #cbd3df;border-radius:7px;min-height:34px}
    .rich-editor-toolbar button{min-width:32px;padding:6px 9px;cursor:pointer}
    .rich-editor-toolbar button:hover,.rich-editor-toolbar select:hover{background:#f8fafc;border-color:#98a7bc}
    .rich-editor-toolbar button:focus,.rich-editor-toolbar select:focus,.rich-editor-toolbar input[type="color"]:focus{outline:none;border-color:#2563eb;box-shadow:0 0 0 3px rgba(37,99,235,.10)}
    .rich-editor-toolbar button:active{transform:none}
    .rich-editor-toolbar select{padding:5px 8px;max-width:145px;cursor:pointer}
    .rich-editor-toolbar input[type="color"]{width:36px;padding:4px;cursor:pointer}
    .rich-editor-toolbar .rich-sep{width:1px;height:22px;background:#d8dee9;margin:0 2px}
    .rich-editor-content{min-height:160px;padding:12px 13px;border:1px solid #cbd3df;border-radius:0 0 7px 7px;background:#fff;color:#101828;outline:none;line-height:1.65;overflow:auto;white-space:normal;box-shadow:inset 0 1px 2px rgba(16,24,40,.03)}
    .rich-editor-content:focus{border-color:#2563eb;box-shadow:0 0 0 3px rgba(37,99,235,.10)}
    .rich-editor-content:empty:before{content:attr(data-placeholder);color:#98a2b3;pointer-events:none}
    .rich-editor-content p{margin:0 0 .75em}
    .rich-editor-content h2{margin:.25em 0 .6em;font-size:1.35em}
    .rich-editor-content h3{margin:.25em 0 .55em;font-size:1.15em}
    .rich-editor-content blockquote{margin:.75em 0;padding-left:12px;border-left:3px solid #cbd3df;color:#667085}
    .rich-editor-content ul,.rich-editor-content ol{padding-left:1.6em}
    .rich-editor-content a{color:#2563eb;text-decoration:underline}
    .rich-editor-wrap + .field-error-msg{margin-top:7px}
    textarea.rich-source{display:none!important}

    /* YouTube önizleme - mevcut kartlara uyumlu */
    .youtube-admin-item .yt-admin-grid{display:grid;grid-template-columns:minmax(0,1fr) 300px;gap:18px;align-items:start}
    .youtube-admin-item .yt-admin-meta{margin-top:7px;color:#667085;font-size:12px;line-height:1.5}
    .yt-admin-preview{position:relative;width:100%;aspect-ratio:16/9;overflow:hidden;border:1px solid #d8dee9;border-radius:9px;background:#f8fafc}
    .yt-admin-preview img{display:block;width:100%;height:100%;object-fit:cover}
    .yt-admin-preview.yt-preview-empty{display:flex;align-items:center;justify-content:center;text-align:center}
    .yt-preview-placeholder{display:flex;flex-direction:column;align-items:center;gap:5px;padding:18px;color:#667085;font-size:13px}
    .yt-preview-placeholder svg{width:30px;height:30px;color:#98a2b3}
    .yt-preview-placeholder small{font-size:11px;color:#98a2b3}
    .yt-admin-play{position:absolute;left:50%;bottom:12px;transform:translateX(-50%);display:inline-flex;align-items:center;gap:7px;min-height:34px;padding:7px 12px;border:1px solid #2563eb;border-radius:7px;background:#2563eb;color:#fff;font-weight:700;font-size:12px;cursor:pointer;box-shadow:0 2px 7px rgba(37,99,235,.18)}
    .yt-admin-play:hover{background:#1d4ed8;border-color:#1d4ed8}
    .yt-modal{position:fixed;inset:0;z-index:9999;display:none;align-items:center;justify-content:center;padding:24px;background:rgba(15,23,42,.72)}
    .yt-modal.open{display:flex}
    .yt-modal-inner{position:relative;width:min(100%,960px);background:#fff;border:1px solid #d8dee9;border-radius:10px;box-shadow:0 18px 50px rgba(15,23,42,.28);padding:12px}
    .yt-close{position:absolute;right:12px;top:12px;z-index:2;display:inline-flex;align-items:center;gap:6px;padding:7px 10px;border:1px solid #cbd3df;border-radius:7px;background:#fff;color:#344054;font-weight:700;cursor:pointer}
    .yt-close:hover{background:#f8fafc}
    .yt-frame{aspect-ratio:16/9;width:100%;background:#000;border-radius:7px;overflow:hidden}
    .yt-frame iframe{display:block;width:100%;height:100%;border:0}

    /* Hesap - mevcut admin-card sisteminde sade görünüm */
    .account-stat-grid{display:grid;grid-template-columns:repeat(5,minmax(0,1fr));gap:12px;margin-bottom:18px}
    .account-stat{appearance:none;width:100%;display:flex;align-items:center;gap:11px;text-align:left;padding:14px 15px;border:1px solid #d8dee9;border-radius:9px;background:#fff;color:#172033;cursor:pointer;transition:border-color .15s ease,background .15s ease,box-shadow .15s ease}
    .account-stat:hover{background:#f8fafc;border-color:#98a7bc;box-shadow:0 2px 8px rgba(15,23,42,.04)}
    .account-stat-icon{display:inline-flex;align-items:center;justify-content:center;flex:0 0 34px;width:34px;height:34px;border-radius:7px;background:#eff4ff;color:#2563eb}
    .account-stat-icon svg{width:18px;height:18px}
    .account-stat strong{display:block;font-size:21px;line-height:1.05;color:#172033}
    .account-stat small{display:block;margin-top:4px;color:#667085;font-size:12px;line-height:1.25}
    .account-tools{display:grid;gap:10px}
    .account-tool{display:flex;align-items:center;gap:12px;padding:13px 14px;border:1px solid #d8dee9;border-radius:8px;background:#fbfcfe;text-decoration:none;color:#172033}
    .account-tool:hover{background:#f8fafc;border-color:#c2cad6}
    .account-tool-icon{display:inline-flex;align-items:center;justify-content:center;flex:0 0 34px;width:34px;height:34px;border-radius:7px;background:#eff4ff;color:#2563eb}
    .account-tool-copy{display:flex;flex-direction:column;min-width:0;flex:1}
    .account-tool-copy strong{font-size:14px;color:#172033}
    .account-tool-copy small{margin-top:3px;color:#667085;font-size:12px;line-height:1.4}
    .account-tool > svg:last-child{color:#667085}
    @media (max-width:900px){.youtube-admin-item .yt-admin-grid{grid-template-columns:1fr}.account-stat-grid{grid-template-columns:repeat(2,minmax(0,1fr))}}
    @media (max-width:700px){.rich-editor-toolbar{gap:4px}.rich-editor-toolbar select{max-width:120px}.rich-editor-content{min-height:140px}.account-stat-grid{grid-template-columns:1fr}}

    /* ================= MEVCUT SITE PALETİ ================= */
    .admin-body{
      --admin-gold:#f2c94c;
      --admin-gold-soft:#d8b23f;
      --admin-bg:#0f151d;
      --admin-surface:#151d27;
      --admin-surface-2:#19232f;
      --admin-field:#101820;
      --admin-border:rgba(255,255,255,.11);
      --admin-border-gold:rgba(242,201,76,.18);
      --admin-text:#f2f3f5;
      --admin-muted:#98a2b3;
      background:var(--admin-bg)!important;
      color:var(--admin-text)!important;
      min-height:initial!important;
    }

    .admin-body .admin-card,
    .admin-body .item-block.managed-item{
      background:var(--admin-surface)!important;
      border-color:var(--admin-border)!important;
      color:var(--admin-text)!important;
    }

    .admin-body .admin-card h2,
    .admin-body .admin-card h3,
    .admin-body .managed-card-header strong,
    .admin-body .fld-label,
    .admin-body .account-tool-copy strong,
    .admin-body .account-stat strong{
      color:var(--admin-text)!important;
    }

    .admin-body .hint,
    .admin-body .help-note,
    .admin-body .yt-admin-meta,
    .admin-body .account-tool-copy small,
    .admin-body .account-stat small{
      color:var(--admin-muted)!important;
    }

    .admin-body .form-row .fld,
    .admin-body input.fld,
    .admin-body textarea.fld,
    .admin-body select.fld,
    .admin-body .form-row input,
    .admin-body .form-row textarea,
    .admin-body .form-row select{
      background:var(--admin-field)!important;
      color:var(--admin-text)!important;
      border-color:var(--admin-border)!important;
      box-shadow:none!important;
    }

    .admin-body input.fld::placeholder,
    .admin-body textarea.fld::placeholder{
      color:#737d8a!important;
    }

    .admin-body .form-row .fld:focus,
    .admin-body input.fld:focus,
    .admin-body textarea.fld:focus,
    .admin-body select.fld:focus{
      border-color:rgba(242,201,76,.55)!important;
      box-shadow:0 0 0 3px rgba(242,201,76,.10)!important;
      outline:none!important;
    }

    .admin-body .managed-card-header{
      border-bottom-color:var(--admin-border)!important;
    }

    .admin-body .managed-delete{
      border-color:rgba(239,68,68,.42)!important;
      color:#ff8d8d!important;
      background:rgba(239,68,68,.055)!important;
    }
    .admin-body .managed-delete:hover{
      background:rgba(239,68,68,.12)!important;
      border-color:rgba(239,68,68,.68)!important;
      color:#ffaaaa!important;
    }

    .admin-body .managed-add{
      border-top-color:rgba(242,201,76,.18)!important;
    }
    .admin-body .managed-add .btn-outline{
      color:var(--admin-gold)!important;
      border-color:rgba(242,201,76,.28)!important;
      background:rgba(242,201,76,.045)!important;
    }
    .admin-body .managed-add .btn-outline:hover{
      background:rgba(242,201,76,.10)!important;
      border-color:rgba(242,201,76,.48)!important;
    }

    /* Zengin metin editörü */
    .admin-body .rich-editor-wrap{
      background:var(--admin-surface-2)!important;
      border-color:var(--admin-border)!important;
      box-shadow:0 10px 28px rgba(0,0,0,.18)!important;
    }
    .admin-body .rich-editor-toolbar{
      background:#131b24!important;
      border-bottom-color:var(--admin-border)!important;
    }
    .admin-body .rich-editor-toolbar button,
    .admin-body .rich-editor-toolbar select,
    .admin-body .rich-editor-toolbar input[type="color"]{
      color:#e8ebef!important;
      background:#1a2430!important;
      border-color:rgba(255,255,255,.11)!important;
    }
    .admin-body .rich-editor-toolbar button:hover,
    .admin-body .rich-editor-toolbar select:hover{
      background:#222f3d!important;
      border-color:rgba(242,201,76,.32)!important;
    }
    .admin-body .rich-editor-toolbar button:focus,
    .admin-body .rich-editor-toolbar select:focus,
    .admin-body .rich-editor-toolbar input[type="color"]:focus{
      border-color:rgba(242,201,76,.58)!important;
      box-shadow:0 0 0 3px rgba(242,201,76,.10)!important;
    }
    .admin-body .rich-editor-toolbar .rich-sep{
      background:rgba(255,255,255,.12)!important;
    }
    .admin-body .rich-editor-content{
      background:#101820!important;
      color:#f1f3f5!important;
      border-color:var(--admin-border)!important;
      box-shadow:none!important;
    }
    .admin-body .rich-editor-content:focus{
      border-color:rgba(242,201,76,.55)!important;
      box-shadow:0 0 0 3px rgba(242,201,76,.10)!important;
    }
    .admin-body .rich-editor-content:empty:before{
      color:#6f7a87!important;
    }
    .admin-body .rich-editor-content blockquote{
      border-left-color:rgba(242,201,76,.50)!important;
      color:#aeb7c2!important;
    }
    .admin-body .rich-editor-content a{
      color:var(--admin-gold)!important;
    }
    .admin-body .rich-editor-content.rich-inline-content{
      min-height:42px!important;height:auto;max-height:130px;padding:9px 11px!important;line-height:1.45;overflow:auto;white-space:normal;
    }
    .admin-body .rich-editor-inline-wrap .rich-editor-toolbar{padding:5px;gap:4px}
    .admin-body .rich-editor-inline-wrap .rich-editor-toolbar button,
    .admin-body .rich-editor-inline-wrap .rich-editor-toolbar select{min-height:28px;padding:4px 7px;font-size:11px}
    .admin-body textarea.rich-source,
    .admin-body input.rich-source{display:none!important}

    /* YouTube önizleme */
    .admin-body .yt-admin-preview{
      border-color:var(--admin-border)!important;
      background:#101820!important;
    }
    .admin-body .yt-admin-meta{color:var(--admin-muted)!important}
    .admin-body .yt-preview-placeholder span{color:#d8dce2!important}
    .admin-body .yt-preview-placeholder small{color:#7f8995!important}
    .admin-body .yt-admin-play{
      border-color:rgba(242,201,76,.44)!important;
      background:rgba(10,14,19,.88)!important;
      color:var(--admin-gold)!important;
      box-shadow:0 5px 18px rgba(0,0,0,.28)!important;
    }
    .admin-body .yt-admin-play:hover{
      background:#171f28!important;
      border-color:rgba(242,201,76,.68)!important;
    }
    .admin-body .yt-modal-inner{
      background:#121a23!important;
      border-color:var(--admin-border)!important;
      box-shadow:0 18px 50px rgba(0,0,0,.45)!important;
    }
    .admin-body .yt-close{
      background:#1a2430!important;
      color:#e8ebef!important;
      border-color:var(--admin-border)!important;
    }
    .admin-body .yt-close:hover{background:#222f3d!important}

    /* Hesap / yedekleme kartları */
    .admin-body .account-stat{
      background:var(--admin-surface-2)!important;
      border-color:var(--admin-border)!important;
      color:var(--admin-text)!important;
    }
    .admin-body .account-stat:hover{
      background:#202c39!important;
      border-color:rgba(242,201,76,.28)!important;
      box-shadow:none!important;
    }
    .admin-body .account-stat-icon{
      color:var(--admin-gold)!important;
      background:rgba(242,201,76,.08)!important;
    }
    .admin-body .account-tools{gap:10px}
    .admin-body .account-tool{
      background:var(--admin-surface-2)!important;
      border-color:var(--admin-border)!important;
      color:var(--admin-text)!important;
    }
    .admin-body .account-tool:hover{
      background:#202c39!important;
      border-color:rgba(242,201,76,.28)!important;
    }
    .admin-body .account-tool-icon{
      background:rgba(242,201,76,.08)!important;
      color:var(--admin-gold)!important;
    }
    .admin-body .account-tool-copy strong{color:var(--admin-text)!important}
    .admin-body .account-tool-copy small{color:var(--admin-muted)!important}
    .admin-body .account-tool > svg:last-child{color:#7f8995!important}

    /* Medya/belge yardımcı alanları */
    .admin-body .image-field,
    .admin-body .images-field,
    .admin-body .docs-field,
    .admin-body .lines-field,
    .admin-body .links-field{
      background:rgba(255,255,255,.025)!important;
      border-color:var(--admin-border)!important;
    }

    .admin-body .doc-item{
      background:#111a23!important;
      border-color:var(--admin-border)!important;
      color:var(--admin-text)!important;
    }

    .admin-body option{
      background:#151d27!important;
      color:#f1f3f5!important;
    }
  
    /* Sertifika ve Ödüller — mevcut koyu/altın yönetim paneli dili */
    .admin-body .award-admin-category{margin-top:18px!important}
    .admin-body .award-admin-category-head{display:flex;align-items:center;justify-content:space-between;margin-bottom:14px;padding-bottom:10px;border-bottom:1px solid rgba(242,201,76,.22)}
    .admin-body .award-admin-category-head h2{margin:0;color:var(--admin-gold,#f2c94c)!important}
    .admin-body .certificate-event-item{margin:0 0 14px!important;padding:16px!important;background:var(--admin-surface-2,#19232f)!important}
    .admin-body .award-admin-intro h2{color:var(--admin-gold,#f2c94c)!important}
    .admin-body .certificate-event-item .managed-card-header{margin-bottom:14px}

</style>
<!-- glass-theme.css is loaded once by the shared admin layout. -->
<link rel="stylesheet" href="rich-editor-controls.css?v=3.4.0">
<link rel="stylesheet" href="admin-liquid-glass.css?v=10.0.0">
<link rel="stylesheet" href="content-redesign.css?v=10.0.1">
<div class="admin-body">
<div class="admin-main">
  <div class="section-container">
    <?php if ($flashOk): ?><div class="admin-alert ok"><?php echo e($flashMsg ?: 'İşlem başarılı.'); ?></div><?php endif; ?>
    <?php if ($flashErr): ?><div class="admin-alert err"><?php echo e($flashMsg ?: 'Bir hata oluştu.'); ?></div><?php endif; ?>

    <div class="admin-tabs">
      <?php foreach ([['genel','Settings','Genel'],['hakkimda','User','Hakkımda'],['radyo','Radio','Radyo Programları'],['tiyatro','Drama','Tiyatro Çalışmaları'],['akademik','GraduationCap','Akademik Çalışmalar'],['etkinlikler','Award','Teşekkür ve Takdir Belgeleri'],['youtube','Youtube','YouTube'],['hesap','Lock','Hesap']] as [$tab,$ic,$label]): $label = $tabTitles[$tab] ?? $label; ?>
        <button type="button" class="admin-tab" data-tab="<?php echo e($tab); ?>"><?php echo icon($ic); ?><?php echo e($label); ?></button>
      <?php endforeach; ?>
    </div>

    <!-- GENEL -->
    <section class="admin-panel" id="panel-genel">
      <form method="post" action="save.php">
        <?php echo csrf_field(); ?><input type="hidden" name="section" value="genel">
        <div class="admin-card">
          <h2>Ana Sayfa (Hero)</h2><p class="hint">Sitenin giriş bölümü bilgileri.</p>
          <div class="form-grid-2">
            <div class="form-row"><label class="fld-label">Başlık</label><input class="fld" name="hero_title" value="<?php echo e($s['hero_title'] ?? ''); ?>"></div>
            <div class="form-row"><label class="fld-label">Alt Başlık</label><input class="fld" name="hero_subtitle" value="<?php echo e($s['hero_subtitle'] ?? ''); ?>"></div>
          </div>
          <div class="form-row"><label class="fld-label">Rozetler (her satıra bir tane)</label><textarea class="fld" name="hero_badges"><?php echo e(implode("\n", jarr($s['hero_badges'] ?? ''))); ?></textarea></div>
          <div class="form-grid-2">
            <?php echo image_upload_field('Hero Arkaplan Görseli','hero_image_url',$s['hero_image_url'] ?? ''); ?>
            <?php echo image_upload_field('Profil Fotoğrafı (1080x1080)','hero_photo_url',$s['hero_photo_url'] ?? ''); ?>
          </div>
          <div class="form-row"><label class="fld-label">Kısa Hakkında Metni</label><textarea class="fld" name="hero_about"><?php echo e($s['hero_about'] ?? ''); ?></textarea></div>
        </div>
        <div class="admin-card">
          <h2>Ana Sayfa – Keşfedin Bölümü</h2>
          <p class="hint">Üst etiket, başlık ve açıklama bağımsızdır. Herhangi birini boş bırakırsanız sitede gösterilmez.</p>
          <div class="form-grid-2">
            <div class="form-row"><label class="fld-label">Üst Etiket</label><input class="fld" name="explore_eyebrow" value="<?php echo e(cms_get_option('explore_eyebrow', 'Keşfedin')); ?>" placeholder="Boş bırakılırsa gizlenir"></div>
            <div class="form-row"><label class="fld-label">Bölüm Başlığı</label><input class="fld" name="explore_title" value="<?php echo e(cms_get_option('explore_title', 'Siteyi Keşfedin')); ?>" placeholder="Boş bırakılırsa gizlenir"></div>
          </div>
          <div class="form-row"><label class="fld-label">Açıklama</label><textarea class="fld" name="explore_description" placeholder="Boş bırakılırsa gizlenir"><?php echo e(cms_get_option('explore_description', 'Kariyer yolculuğu, projeler, portföy ve iletişim bilgilerine aşağıdaki sayfalardan ulaşabilirsiniz.')); ?></textarea></div>
        </div>
        <div class="admin-card">
          <h2>İletişim</h2><p class="hint">İletişim sayfasında görünen bilgiler.</p>
          <div class="form-grid-2">
            <div class="form-row"><label class="fld-label">İletişim Üst Etiketi</label><input class="fld" name="contact_eyebrow" value="<?php echo e(cms_get_option('contact_eyebrow', 'İletişim')); ?>" placeholder="Boş bırakılırsa gizlenir"></div>
            <div class="form-row"><label class="fld-label">İletişim Başlığı</label><input class="fld" name="contact_title" value="<?php echo e(cms_get_option('contact_title', 'Bana Ulaşın')); ?>" placeholder="Boş bırakılırsa gizlenir"></div>
          </div>
          <div class="form-row"><label class="fld-label">İletişim Açıklaması</label><textarea class="fld" name="contact_description"><?php echo e($s['contact_description'] ?? ''); ?></textarea></div>
          <div class="form-grid-2">
            <div class="form-row"><label class="fld-label">E-Posta 1</label><input class="fld" name="email1" value="<?php echo e($s['email1'] ?? ''); ?>"></div>
            <div class="form-row"><label class="fld-label">E-Posta 2</label><input class="fld" name="email2" value="<?php echo e($s['email2'] ?? ''); ?>"></div>
          </div>
          <div class="form-row"><label class="fld-label">Adres</label><input class="fld" name="address" value="<?php echo e($s['address'] ?? ''); ?>"></div>
        </div>
        <div class="admin-card"><h2>Alt Bilgi (Footer)</h2><div class="form-row"><label class="fld-label">Footer Metni</label><input class="fld" name="footer_text" value="<?php echo e($s['footer_text'] ?? ''); ?>"></div></div>
        <button type="submit" class="btn btn-primary"><?php echo icon('Save'); ?>Kaydet</button>
      </form>
    </section>

    <!-- HAKKIMDA -->
    <section class="admin-panel" id="panel-hakkimda">
      <form method="post" action="save.php">
        <?php echo csrf_field(); ?><input type="hidden" name="section" value="hakkimda">
        <div class="admin-card">
          <h2>Başlık</h2><p class="hint">Üst etiket, başlık ve açıklama birbirinden bağımsızdır. Alanları boş bırakabilirsiniz; boş alan gösterilmez. Üst etiket ana başlıkla aynıysa tekrar etmemesi için gizlenir.</p>
          <div class="form-grid-2">
            <div class="form-row"><label class="fld-label">Üst Etiket</label><input class="fld" name="about_eyebrow" value="<?php echo e($s['about_eyebrow'] ?? ''); ?>"></div>
            <div class="form-row"><label class="fld-label">Başlık</label><input class="fld" name="about_title" value="<?php echo e($s['about_title'] ?? ''); ?>"></div>
          </div>
          <div class="form-row"><label class="fld-label">Açıklama</label><textarea class="fld" name="about_description"><?php echo e($s['about_description'] ?? ''); ?></textarea></div>
        </div>
        <div class="admin-card">
          <h2>Paragraflar</h2><p class="hint">Herhangi bir içerik varsa kaydedilir. İstediğiniz kadar paragraf ekleyebilirsiniz.</p>
          <div id="about-paragraph-list">
            <?php foreach ($paragraphs as $i=>$p): if (!empty($p['deleted'])) continue; $ek='paragraph_content['.$i.']'; ?>
              <div class="item-block managed-item">
                <div class="managed-card-header"><strong>Paragraf</strong><button type="button" class="btn managed-delete" data-existing="1">Sil</button></div>
                <input type="hidden" name="paragraph_delete[]" value="0" class="delete-flag">
                <div class="form-row"><textarea class="fld<?php echo field_error_class($sectionErrors,$ek); ?>" name="paragraph_content[]" style="min-height:140px;"><?php echo e($p['content'] ?? ''); ?></textarea><?php echo field_error_message($sectionErrors,$ek); ?></div>
              </div>
            <?php endforeach; ?>
          </div>
          <div id="about-paragraph-new"></div>
          <div class="managed-add"><button type="button" class="btn btn-outline js-add" data-target="about-paragraph-new" data-template="tmpl-about-paragraph">+ YENİ EKLE</button></div>
        </div>
        <div class="admin-card">
          <h2>Öne Çıkanlar</h2><p class="hint">Başlığı boş olanlar kaydedilmez.</p>
          <div id="highlight-list">
            <?php foreach ($highlights as $i=>$h): if (!empty($h['deleted'])) continue; $ek='h_title['.$i.']'; ?>
              <div class="item-block managed-item">
                <div class="managed-card-header"><strong>Öne Çıkan</strong><button type="button" class="btn managed-delete" data-existing="1">Sil</button></div>
                <input type="hidden" name="h_delete[]" value="0" class="delete-flag">
                <div class="form-grid-2">
                  <div class="form-row"><label class="fld-label">İkon</label><select class="fld" name="h_icon[]"><?php echo icon_options($ICON_OPTS,$h['icon'] ?? 'BookOpen'); ?></select></div>
                  <div class="form-row"><label class="fld-label">Başlık</label><input class="fld<?php echo field_error_class($sectionErrors,$ek); ?>" name="h_title[]" value="<?php echo e($h['title'] ?? ''); ?>"><?php echo field_error_message($sectionErrors,$ek); ?></div>
                </div>
                <div class="form-row"><label class="fld-label">Metin</label><textarea class="fld" name="h_text[]"><?php echo e($h['text'] ?? ''); ?></textarea></div>
                <?php echo images_field('Görseller (sınırsız, her satıra bir adres)','h_images[]',$h['images'] ?? ''); ?>
              </div>
            <?php endforeach; ?>
          </div>
          <div id="highlight-new"></div>
          <div class="managed-add"><button type="button" class="btn btn-outline js-add" data-target="highlight-new" data-template="tmpl-highlight">+ YENİ EKLE</button></div>
        </div>
        <button type="submit" class="btn btn-primary"><?php echo icon('Save'); ?>Kaydet</button>
      </form>
    </section>

    <!-- RADYO -->
    <section class="admin-panel" id="panel-radyo">
      <form method="post" action="save.php">
        <?php echo csrf_field(); ?><input type="hidden" name="section" value="radyo">
        <div class="admin-card">
          <h2>Başlık</h2><p class="hint">Üst etiket, başlık ve açıklama bağımsızdır. Boş alan gösterilmez; üst etiket başlıkla aynıysa tekrar etmemesi için gizlenir. Bu başlıklar Radyo Programları sayfasında ve ana sayfadaki öne çıkan radyo bölümünde kullanılır.</p>
          <div class="form-grid-2">
            <div class="form-row"><label class="fld-label">Üst Etiket</label><input class="fld" name="projects_eyebrow" value="<?php echo e($s['projects_eyebrow'] ?? ''); ?>"></div>
            <div class="form-row"><label class="fld-label">Başlık</label><input class="fld" name="projects_title" value="<?php echo e($s['projects_title'] ?? ''); ?>"></div>
          </div>
          <div class="form-row"><label class="fld-label">Açıklama</label><textarea class="fld" name="projects_description"><?php echo e($s['projects_description'] ?? ''); ?></textarea></div>
        </div>
        <div class="admin-card">
          <h2>Radyo Programları</h2><p class="hint">Kartta herhangi bir gerçek içerik varsa kaydedilir. Tamamen boş kartlar kaydedilmez.</p>
          <div id="radio-list">
            <?php foreach ($projects as $i=>$p): if (!empty($p['deleted'])) continue; $et='p_title['.$i.']'; ?>
              <div class="item-block managed-item radio-item">
                <div class="managed-card-header"><strong>Radyo Programı</strong><button type="button" class="btn managed-delete" data-existing="1">Sil</button></div>
                <input type="hidden" name="p_delete[]" value="0" class="delete-flag">
                <div class="form-grid-2">
                  <div class="form-row"><label class="fld-label">Rozet</label><input class="fld" name="p_badge[]" value="<?php echo e($p['badge'] ?? ''); ?>"></div>
                  <div class="form-row"><label class="fld-label">Başlık</label><input class="fld<?php echo field_error_class($radioErrors,$et); ?>" name="p_title[]" value="<?php echo e($p['title'] ?? ''); ?>"><?php echo field_error_message($radioErrors,$et); ?></div>
                </div>
                <div class="form-row"><label class="fld-label">Açıklama</label><textarea class="fld" name="p_desc[]" style="min-height:160px;"><?php echo e($p['description'] ?? ''); ?></textarea></div>
                <div class="form-grid-2">
                  <?php echo image_upload_field('Ana Görsel','p_image[]',$p['image_url'] ?? ''); ?>
                  <div class="form-row"><label class="fld-label">Ödül (opsiyonel)</label><input class="fld" name="p_award[]" value="<?php echo e($p['award'] ?? ''); ?>"></div>
                </div>
                <div class="form-row"><label class="fld-label">Yayın Noktaları</label><textarea class="fld" name="p_locations[]" placeholder="Her satıra bir tane"><?php echo e(implode("\n",jarr($p['locations'] ?? ''))); ?></textarea></div>
                <?php echo images_field('Ek Görseller (sınırsız)','p_images[]',$p['images'] ?? ''); ?>
                <?php echo lines_field('Videolar (YouTube bağlantıları, her satıra bir tane)','p_videos[]',$p['videos'] ?? '','https://www.youtube.com/watch?v=...'); ?>
                <?php echo docs_upload_field('p_documents[]',$p['documents'] ?? '[]','Makaleler ve Belgeler (PDF / Word)'); ?>
              </div>
            <?php endforeach; ?>
          </div>
          <div id="radio-new"></div>
          <div class="managed-add"><button type="button" class="btn btn-outline js-add" data-target="radio-new" data-template="tmpl-radio">+ YENİ EKLE</button></div>
        </div>
        <button type="submit" class="btn btn-primary"><?php echo icon('Save'); ?>Kaydet</button>
      </form>
    </section>

    <!-- TIYATRO -->
    <section class="admin-panel" id="panel-tiyatro">
      <form method="post" action="save.php">
        <?php echo csrf_field(); ?><input type="hidden" name="section" value="tiyatro">
        <div class="admin-card"><h2>Başlık</h2><p class="hint">Üst etiket, başlık ve açıklama birbirinden bağımsızdır. Alanları boş bırakabilirsiniz; boş alan gösterilmez. Üst etiket ana başlıkla aynıysa tekrar etmemesi için gizlenir.</p><div class="form-grid-2"><div class="form-row"><label class="fld-label">Üst Etiket</label><input class="fld" name="theater_eyebrow" value="<?php echo e($s['theater_eyebrow'] ?? ''); ?>"></div><div class="form-row"><label class="fld-label">Başlık</label><input class="fld" name="theater_title" value="<?php echo e($s['theater_title'] ?? ''); ?>"></div></div><div class="form-row"><label class="fld-label">Açıklama</label><textarea class="fld" name="theater_description"><?php echo e($s['theater_description'] ?? ''); ?></textarea></div></div>

        <div class="admin-card"><h2>Yönettiği Oyunlar</h2><p class="hint">İstediğiniz kadar oyun ekleyebilirsiniz.</p><div id="directed-list">
        <?php foreach ($tDirected as $i=>$w): if (!empty($w['deleted'])) continue; ?>
          <div class="item-block managed-item"><div class="managed-card-header"><strong>Yönettiği Oyun</strong><button type="button" class="btn managed-delete" data-existing="1">Sil</button></div><input type="hidden" name="td_delete[]" value="0" class="delete-flag"><div class="form-row"><label class="fld-label">Oyun Adı</label><input class="fld" name="td_title[]" value="<?php echo e($w['title'] ?? ''); ?>"></div><div class="form-row"><label class="fld-label">Açıklama</label><textarea class="fld" name="td_desc[]"><?php echo e($w['description'] ?? ''); ?></textarea></div><?php echo images_field('Görseller (sınırsız)','td_images[]',$w['images'] ?? ''); ?><?php echo lines_field('Videolar (YouTube bağlantıları)','td_videos[]',$w['videos'] ?? '','https://www.youtube.com/watch?v=...'); ?></div>
        <?php endforeach; ?></div><div id="directed-new"></div><div class="managed-add"><button type="button" class="btn btn-outline js-add" data-target="directed-new" data-template="tmpl-directed">+ YENİ EKLE</button></div></div>

        <div class="admin-card"><h2>Yazdığı Oyunlar</h2><p class="hint">İstediğiniz kadar oyun ekleyebilirsiniz.</p><div id="written-list">
        <?php foreach ($tWritten as $i=>$w): if (!empty($w['deleted'])) continue; ?>
          <div class="item-block managed-item"><div class="managed-card-header"><strong>Yazdığı Oyun</strong><button type="button" class="btn managed-delete" data-existing="1">Sil</button></div><input type="hidden" name="tw_delete[]" value="0" class="delete-flag"><div class="form-row"><label class="fld-label">Oyun Adı</label><input class="fld" name="tw_title[]" value="<?php echo e($w['title'] ?? ''); ?>"></div><div class="form-row"><label class="fld-label">Giriş / Açıklama Metni</label><textarea class="fld" name="tw_desc[]" style="min-height:140px;"><?php echo e($w['description'] ?? ''); ?></textarea></div><?php echo images_field('Görseller (sınırsız)','tw_images[]',$w['images'] ?? ''); ?><?php echo docs_upload_field('tw_documents[]',$w['documents'] ?? '[]','Oyun Metni (PDF / Word)'); ?></div>
        <?php endforeach; ?></div><div id="written-new"></div><div class="managed-add"><button type="button" class="btn btn-outline js-add" data-target="written-new" data-template="tmpl-written">+ YENİ EKLE</button></div></div>
        <button type="submit" class="btn btn-primary"><?php echo icon('Save'); ?>Kaydet</button>
      </form>
    </section>

    <!-- AKADEMİK -->
    <section class="admin-panel" id="panel-akademik">
      <form method="post" action="save.php">
        <?php echo csrf_field(); ?><input type="hidden" name="section" value="akademik">
        <div class="admin-card"><h2>Başlık</h2><p class="hint">Üst etiket, başlık ve açıklama birbirinden bağımsızdır. Alanları boş bırakabilirsiniz; boş alan gösterilmez. Üst etiket ana başlıkla aynıysa tekrar etmemesi için gizlenir.</p><div class="form-grid-2"><div class="form-row"><label class="fld-label">Üst Etiket</label><input class="fld" name="academic_eyebrow" value="<?php echo e($s['academic_eyebrow'] ?? ''); ?>"></div><div class="form-row"><label class="fld-label">Başlık</label><input class="fld" name="academic_title" value="<?php echo e($s['academic_title'] ?? ''); ?>"></div></div><div class="form-row"><label class="fld-label">Açıklama</label><textarea class="fld" name="academic_description"><?php echo e($s['academic_description'] ?? ''); ?></textarea></div></div>
        <?php foreach ([['book','ab','Kitap',$aBook],['thesis','at','Tez',$aThesis],['article','am','Makaleler',$aArticle]] as [$kind,$pref,$lbl,$rows]): ?>
          <div class="admin-card"><h2><?php echo e($lbl); ?></h2><p class="hint">İstediğiniz kadar kayıt ekleyebilirsiniz.</p><div id="acad-<?php echo e($pref); ?>-list">
          <?php foreach ($rows as $i=>$w): if (!empty($w['deleted'])) continue; $ek=$pref.'_title['.$i.']'; ?>
            <div class="item-block managed-item"><div class="managed-card-header"><strong><?php echo e($lbl); ?></strong><button type="button" class="btn managed-delete" data-existing="1">Sil</button></div><input type="hidden" name="<?php echo $pref; ?>_delete[]" value="0" class="delete-flag"><div class="form-row"><label class="fld-label">Başlık</label><input class="fld<?php echo field_error_class($sectionErrors,$ek); ?>" name="<?php echo $pref; ?>_title[]" value="<?php echo e($w['title'] ?? ''); ?>"><?php echo field_error_message($sectionErrors,$ek); ?></div><div class="form-row"><label class="fld-label">Metin</label><textarea class="fld" name="<?php echo $pref; ?>_desc[]"><?php echo e($w['description'] ?? ''); ?></textarea></div><?php echo images_field('Görseller (sınırsız)',$pref.'_images[]',$w['images'] ?? ''); ?><?php echo links_field('Bağlantılar',$pref.'_links[]',$w['links'] ?? ''); ?><?php echo docs_upload_field($pref.'_documents[]',$w['documents'] ?? '[]','Belgeler ve PDF'); ?></div>
          <?php endforeach; ?></div><div id="acad-<?php echo e($pref); ?>-new"></div><div class="managed-add"><button type="button" class="btn btn-outline js-add" data-target="acad-<?php echo e($pref); ?>-new" data-template="tmpl-acad-<?php echo e($pref); ?>">+ YENİ EKLE</button></div></div>
        <?php endforeach; ?>
        <button type="submit" class="btn btn-primary"><?php echo icon('Save'); ?>Kaydet</button>
      </form>
    </section>

    <!-- TEŞEKKÜR VE TAKDİR BELGELERİ -->
    <section class="admin-panel" id="panel-etkinlikler">
      <form method="post" action="save.php">
        <?php echo csrf_field(); ?><input type="hidden" name="section" value="etkinlikler">
        <div class="admin-card award-admin-intro">
          <h2><?php echo e($tabTitles['etkinlikler']); ?></h2>
          <div class="switch-row" style="margin-bottom:16px;"><label class="switch"><input type="checkbox" name="events_enabled" value="1" <?php echo !empty($s['events_enabled']) ? 'checked' : ''; ?>><span class="slider"></span></label><span><?php echo e($tabTitles['etkinlikler']); ?> bölümünü ana sayfada göster</span></div>
          <p class="hint">Üst etiket, bölüm başlığı ve açıklama bağımsızdır. Boş alan gösterilmez; üst etiket başlıkla aynıysa tekrar etmemesi için gizlenir. Menü adı otomatik kopyalanmaz.</p>
          <div class="form-grid-2">
            <div class="form-row"><label class="fld-label">Üst Etiket</label><input class="fld" name="events_eyebrow" value="<?php echo e(certificate_awards_setting($s, 'events_eyebrow')); ?>" placeholder="Boş bırakılırsa gösterilmez"></div>
            <div class="form-row"><label class="fld-label">Bölüm Başlığı</label><input class="fld" name="events_title" value="<?php echo e(certificate_awards_setting($s, 'events_title')); ?>" placeholder="Boş bırakılırsa gösterilmez"></div>
          </div>
          <div class="form-row"><label class="fld-label">Açıklama</label><textarea class="fld" name="events_description" placeholder="Boş bırakılırsa gösterilmez"><?php echo e($s['events_description'] ?? ''); ?></textarea></div>
        </div>
        <div class="admin-card award-admin-category">
          <h2>Kategori Başlıkları</h2>
          <p class="hint">Bu adlar ana sayfadaki belge gruplarında ve Sertifika / Ödüller sayfasında görünür. Değiştirmek mevcut belge kayıtlarını taşımaz veya silmez.</p>
          <div class="form-grid-2">
            <?php foreach ($awardCategories as $categoryKey => $categoryLabel): ?>
              <div class="form-row">
                <label class="fld-label"><?php echo e($awardCategoryDefaults[$categoryKey] ?? $categoryKey); ?></label>
                <input class="fld" name="award_category_labels[<?php echo e($categoryKey); ?>]" maxlength="100" value="<?php echo e($categoryLabel); ?>">
              </div>
            <?php endforeach; ?>
          </div>
        </div>
        <?php foreach ($awardCategories as $categoryKey => $categoryLabel): $canonicalCategory = $awardCategoryDefaults[$categoryKey]; ?>
          <div class="admin-card award-admin-category">
            <div class="award-admin-category-head"><h2><?php echo e($categoryLabel); ?></h2></div>
            <div id="event-list-<?php echo e($categoryKey); ?>">
              <?php foreach (($awardEventGroups[$canonicalCategory] ?? []) as $i => $ev): ?>
                <div class="item-block managed-item certificate-event-item">
                  <div class="managed-card-header"><strong><?php echo e($categoryLabel); ?></strong><button type="button" class="btn managed-delete" data-existing="1">Sil</button></div>
                  <input type="hidden" name="e_type[]" value="<?php echo e($canonicalCategory); ?>">
                  <input type="hidden" name="e_delete[]" value="0" class="delete-flag">
                  <div class="form-row"><label class="fld-label">Başlık</label><input class="fld" name="e_title[]" value="<?php echo e($ev['title'] ?? ''); ?>"></div>
                  <div class="form-row"><label class="fld-label">Açıklama</label><textarea class="fld" name="e_desc[]"><?php echo e($ev['description'] ?? ''); ?></textarea></div>
                  <div class="form-grid-2">
                    <div class="form-row"><label class="fld-label">Tarih (opsiyonel)</label><input class="fld" name="e_date[]" value="<?php echo e($ev['date_text'] ?? ''); ?>"></div>
                    <div class="form-row"><label class="fld-label">Konum (opsiyonel)</label><input class="fld" name="e_location[]" value="<?php echo e($ev['location'] ?? ''); ?>"></div>
                  </div>
                  <?php echo image_upload_field('Kapak Görseli / Belge','e_image[]',$ev['image_url'] ?? ''); ?>
                  <?php echo images_field('Ek Fotoğraflar ve Görseller (sınırsız)','e_images[]',$ev['images'] ?? ''); ?>
                </div>
              <?php endforeach; ?>
            </div>
            <div id="event-new-<?php echo e($categoryKey); ?>"></div>
            <div class="managed-add"><button type="button" class="btn btn-outline js-add" data-target="event-new-<?php echo e($categoryKey); ?>" data-template="tmpl-event-<?php echo e($categoryKey); ?>">+ YENİ EKLE</button></div>
          </div>
        <?php endforeach; ?>
        <button type="submit" class="btn btn-primary"><?php echo icon('Save'); ?>Kaydet</button>
      </form>
    </section>

    <!-- YOUTUBE -->
    <section class="admin-panel" id="panel-youtube">
      <form method="post" action="save.php">
        <?php echo csrf_field(); ?><input type="hidden" name="section" value="youtube">
        <div class="admin-card"><h2>YouTube Bölümü</h2><p class="hint">Üst etiket, başlık ve açıklama birbirinden bağımsızdır. Boş bıraktığınız alanlar sitede gösterilmez; üst etiket başlıkla aynıysa gizlenir.</p><div class="switch-row" style="margin-bottom:16px;"><label class="switch"><input type="checkbox" name="youtube_enabled" value="1" <?php echo !empty($s['youtube_enabled']) ? 'checked' : ''; ?>><span class="slider"></span></label><span>YouTube bölümünü ana sayfada göster</span></div><div class="form-grid-2"><div class="form-row"><label class="fld-label">Kanal Adresi</label><input class="fld" name="youtube_channel_url" value="<?php echo e($s['youtube_channel_url'] ?? ''); ?>" placeholder="https://www.youtube.com/@kullanici"></div><div class="form-row"><label class="fld-label">İlk yüklemede gösterilecek video sayısı</label><input class="fld" type="number" min="1" max="20" name="youtube_count" value="<?php echo e((string)($s['youtube_count'] ?? 6)); ?>"><div class="help-note">İlk açılışta bu kadar video kartı görünür; aşağı kaydırdıkça diğer videolar otomatik açılır. Kanal akışı açıksa sistem güncel videoları getirir; kanal erişilemezse aşağıdaki manuel liste yedek olarak kullanılır.</div></div></div><div class="form-grid-2"><div class="form-row"><label class="fld-label">Üst Etiket</label><input class="fld" name="youtube_eyebrow" value="<?php echo e($s['youtube_eyebrow'] ?? ''); ?>"></div><div class="form-row"><label class="fld-label">Başlık</label><input class="fld" name="youtube_title" value="<?php echo e($s['youtube_title'] ?? ''); ?>"></div></div><div class="form-row"><label class="fld-label">Açıklama</label><textarea class="fld" name="youtube_description"><?php echo e($s['youtube_description'] ?? ''); ?></textarea></div></div>
        <div class="admin-card"><h2>Videolar</h2><p class="hint">İstediğiniz kadar video ekleyin. Her kartta bağlantı ve başlık bulunur.</p><div id="youtube-list">
        <?php foreach ($ytVideos as $i=>$v): if (!empty($v['deleted'])) continue; ?>
          <div class="item-block managed-item youtube-admin-item"><div class="managed-card-header"><strong>YouTube Videosu</strong><button type="button" class="btn managed-delete" data-existing="1">Sil</button></div><input type="hidden" name="yt_delete[]" value="0" class="delete-flag"><div class="yt-admin-grid"><div><div class="form-row"><label class="fld-label">Video URL</label><input class="fld" name="yt_url[]" value="<?php echo e($v['url'] ?? ''); ?>" placeholder="https://www.youtube.com/watch?v=..." data-yt-url></div><div class="form-row"><label class="fld-label">Başlık (opsiyonel)</label><input class="fld" name="yt_title[]" value="<?php echo e($v['title'] ?? ''); ?>"></div><div class="yt-admin-meta">YouTube bağlantısını girince sağdaki küçük resim otomatik güncellenir.</div></div><?php echo youtube_preview($v['url'] ?? ''); ?></div></div>
        <?php endforeach; ?></div><div id="youtube-new"></div><div class="managed-add"><button type="button" class="btn btn-outline js-add" data-target="youtube-new" data-template="tmpl-youtube">+ YENİ EKLE</button></div></div>
        <button type="submit" class="btn btn-primary"><?php echo icon('Save'); ?>Kaydet</button>
      </form>
    </section>

    <!-- HESAP -->
    <section class="admin-panel" id="panel-hesap">
      <div class="admin-card">
        <h2>İçerik Sayıları</h2>
        <p class="hint">Yönetim panelindeki mevcut kayıtların toplamı.</p>
        <div class="account-stat-grid">
          <button class="account-stat" type="button" data-tab-jump="radyo"><span class="account-stat-icon"><?php echo icon('Radio'); ?></span><span><strong><?php echo count($projects); ?></strong><small>Radyo programı</small></span></button>
          <button class="account-stat" type="button" data-tab-jump="tiyatro"><span class="account-stat-icon"><?php echo icon('Theater'); ?></span><span><strong><?php echo count($tDirected) + count($tWritten); ?></strong><small>Tiyatro çalışması</small></span></button>
          <button class="account-stat" type="button" data-tab-jump="akademik"><span class="account-stat-icon"><?php echo icon('GraduationCap'); ?></span><span><strong><?php echo count($aBook) + count($aThesis) + count($aArticle); ?></strong><small>Akademik çalışma</small></span></button>
          <button class="account-stat" type="button" data-tab-jump="etkinlikler"><span class="account-stat-icon"><?php echo icon('CalendarDays'); ?></span><span><strong><?php echo count($events); ?></strong><small>Sertifika / Ödül</small></span></button>
          <button class="account-stat" type="button" data-tab-jump="youtube"><span class="account-stat-icon"><?php echo icon('Youtube'); ?></span><span><strong><?php echo count($ytVideos); ?></strong><small>YouTube kaydı</small></span></button>
        </div>
      </div>

      <div class="admin-card">
        <h2>Yedekleme</h2>
        <p class="hint">Veritabanı ve uploads klasörünün yedeğini yönetin.</p>
        <div class="account-tools">
          <form class="account-tool" method="post" action="backup.php">
            <input type="hidden" name="csrf" value="<?php echo e(csrf_token()); ?>">
            <span class="account-tool-icon"><?php echo icon('DatabaseBackup'); ?></span>
            <span class="account-tool-copy"><strong>Şimdi yedek al</strong><small>Veritabanı ve uploads klasörünün tam yedeğini oluştur.</small></span>
            <button class="btn btn-primary btn-sm" type="submit">Yedekle</button>
          </form>
          <a class="account-tool" href="backup.php">
            <span class="account-tool-icon"><?php echo icon('Activity'); ?></span>
            <span class="account-tool-copy"><strong>Yedekleme yönetimi</strong><small>Son yedekleri ve yedekleme durumunu görüntüle.</small></span>
            <?php echo icon('ArrowUpRight'); ?>
          </a>
        </div>
      </div>
      <form method="post" action="save.php"><input type="hidden" name="csrf" value="<?php echo e(csrf_token()); ?>"><input type="hidden" name="section" value="account"><div class="admin-card"><div class="account-card-head"><div><p class="admin-kicker">Hesap</p><h2>Şifre değiştir</h2></div></div><p class="hint">Giriş hesabı: <strong><?php echo e($me['email']); ?></strong></p><div class="form-row"><label class="fld-label">Mevcut Şifre</label><input class="fld" type="password" name="current_password" autocomplete="current-password" required></div><div class="form-grid-2"><div class="form-row"><label class="fld-label">Yeni Şifre</label><input class="fld" type="password" name="new_password" autocomplete="new-password" minlength="12" required></div><div class="form-row"><label class="fld-label">Yeni Şifre (Tekrar)</label><input class="fld" type="password" name="confirm_password" autocomplete="new-password" minlength="12" required></div></div><button type="submit" class="btn btn-primary"><?php echo icon('Save'); ?>Şifreyi Güncelle</button></div></form>
    </section>

  </div>
</div>
</div>

<!-- ===================== TEMPLATES ===================== -->

<template id="tmpl-about-paragraph">
  <div class="item-block managed-item">
    <div class="managed-card-header"><strong>Yeni Paragraf</strong><button type="button" class="btn managed-delete" data-existing="0">Taslağı Kaldır</button></div>
    <input type="hidden" name="paragraph_delete[]" value="0" class="delete-flag">
    <div class="form-row"><textarea class="fld" name="paragraph_content[]" style="min-height:140px;"></textarea></div>
  </div>
</template>

<template id="tmpl-highlight">
  <div class="item-block managed-item">
    <div class="managed-card-header"><strong>Yeni Öne Çıkan</strong><button type="button" class="btn managed-delete" data-existing="0">Taslağı Kaldır</button></div>
    <input type="hidden" name="h_delete[]" value="0" class="delete-flag">
    <div class="form-grid-2"><div class="form-row"><label class="fld-label">İkon</label><select class="fld" name="h_icon[]"><?php echo icon_options($ICON_OPTS,'BookOpen'); ?></select></div><div class="form-row"><label class="fld-label">Başlık</label><input class="fld" name="h_title[]"></div></div>
    <div class="form-row"><label class="fld-label">Metin</label><textarea class="fld" name="h_text[]"></textarea></div>
    <?php echo images_field('Görseller (sınırsız)','h_images[]','[]'); ?>
  </div>
</template>

<template id="tmpl-radio">
  <div class="item-block managed-item">
    <div class="managed-card-header"><strong>Yeni Radyo Programı</strong><button type="button" class="btn managed-delete" data-existing="0">Taslağı Kaldır</button></div>
    <input type="hidden" name="p_delete[]" value="0" class="delete-flag">
    <div class="form-grid-2"><div class="form-row"><label class="fld-label">Rozet</label><input class="fld" name="p_badge[]" value="Radyo Programı"></div><div class="form-row"><label class="fld-label">Başlık</label><input class="fld" name="p_title[]"></div></div>
    <div class="form-row"><label class="fld-label">Açıklama</label><textarea class="fld" name="p_desc[]" style="min-height:160px;"></textarea></div>
    <div class="form-grid-2"><?php echo image_upload_field('Ana Görsel','p_image[]',''); ?><div class="form-row"><label class="fld-label">Ödül (opsiyonel)</label><input class="fld" name="p_award[]"></div></div>
    <div class="form-row"><label class="fld-label">Yayın Noktaları</label><textarea class="fld" name="p_locations[]"></textarea></div>
    <?php echo images_field('Ek Görseller (sınırsız)','p_images[]','[]'); ?>
    <?php echo lines_field('Videolar (YouTube bağlantıları, her satıra bir tane)','p_videos[]','[]','https://www.youtube.com/watch?v=...'); ?>
    <?php echo docs_upload_field('p_documents[]','[]','Makaleler ve Belgeler (PDF / Word)'); ?>
  </div>
</template>

<template id="tmpl-directed">
  <div class="item-block managed-item">
    <div class="managed-card-header"><strong>Yeni Yönettiği Oyun</strong><button type="button" class="btn managed-delete" data-existing="0">Taslağı Kaldır</button></div>
    <input type="hidden" name="td_delete[]" value="0" class="delete-flag">
    <div class="form-row"><label class="fld-label">Oyun Adı</label><input class="fld" name="td_title[]"></div>
    <div class="form-row"><label class="fld-label">Açıklama</label><textarea class="fld" name="td_desc[]"></textarea></div>
    <?php echo images_field('Görseller (sınırsız)','td_images[]','[]'); ?>
    <?php echo lines_field('Videolar (YouTube bağlantıları)','td_videos[]','[]','https://www.youtube.com/watch?v=...'); ?>
  </div>
</template>

<template id="tmpl-written">
  <div class="item-block managed-item">
    <div class="managed-card-header"><strong>Yeni Yazdığı Oyun</strong><button type="button" class="btn managed-delete" data-existing="0">Taslağı Kaldır</button></div>
    <input type="hidden" name="tw_delete[]" value="0" class="delete-flag">
    <div class="form-row"><label class="fld-label">Oyun Adı</label><input class="fld" name="tw_title[]"></div>
    <div class="form-row"><label class="fld-label">Giriş / Açıklama Metni</label><textarea class="fld" name="tw_desc[]" style="min-height:140px;"></textarea></div>
    <?php echo images_field('Görseller (sınırsız)','tw_images[]','[]'); ?>
    <?php echo docs_upload_field('tw_documents[]','[]','Oyun Metni (PDF / Word)'); ?>
  </div>
</template>

<?php foreach ([['ab','Kitap'],['at','Tez'],['am','Makaleler']] as [$pref,$label]): ?>
<template id="tmpl-acad-<?php echo e($pref); ?>">
  <div class="item-block managed-item">
    <div class="managed-card-header"><strong>Yeni <?php echo e($label); ?></strong><button type="button" class="btn managed-delete" data-existing="0">Taslağı Kaldır</button></div>
    <input type="hidden" name="<?php echo e($pref); ?>_delete[]" value="0" class="delete-flag">
    <div class="form-row"><label class="fld-label">Başlık</label><input class="fld" name="<?php echo e($pref); ?>_title[]"></div>
    <div class="form-row"><label class="fld-label">Metin</label><textarea class="fld" name="<?php echo e($pref); ?>_desc[]"></textarea></div>
    <?php echo images_field('Görseller (sınırsız)',$pref.'_images[]','[]'); ?>
    <?php echo links_field('Bağlantılar',$pref.'_links[]','[]'); ?>
    <?php echo docs_upload_field($pref.'_documents[]','[]','Belgeler ve PDF'); ?>
  </div>
</template>
<?php endforeach; ?>

<?php foreach ($awardCategories as $categoryKey => $categoryLabel): $canonicalCategory = $awardCategoryDefaults[$categoryKey]; ?>
<template id="tmpl-event-<?php echo e($categoryKey); ?>">
  <div class="item-block managed-item certificate-event-item">
    <div class="managed-card-header"><strong><?php echo e($categoryLabel); ?></strong><button type="button" class="btn managed-delete" data-existing="0">Taslağı Kaldır</button></div>
    <input type="hidden" name="e_type[]" value="<?php echo e($canonicalCategory); ?>">
    <input type="hidden" name="e_delete[]" value="0" class="delete-flag">
    <div class="form-row"><label class="fld-label">Başlık</label><input class="fld" name="e_title[]"></div>
    <div class="form-row"><label class="fld-label">Açıklama</label><textarea class="fld" name="e_desc[]"></textarea></div>
    <div class="form-grid-2"><div class="form-row"><label class="fld-label">Tarih (opsiyonel)</label><input class="fld" name="e_date[]"></div><div class="form-row"><label class="fld-label">Konum (opsiyonel)</label><input class="fld" name="e_location[]"></div></div>
    <?php echo image_upload_field('Kapak Görseli / Belge','e_image[]',''); ?>
    <?php echo images_field('Ek Fotoğraflar ve Görseller (sınırsız)','e_images[]','[]'); ?>
  </div>
</template>
<?php endforeach; ?>

<template id="tmpl-youtube">
  <div class="item-block managed-item youtube-admin-item">
    <div class="managed-card-header"><strong>Yeni YouTube Videosu</strong><button type="button" class="btn managed-delete" data-existing="0">Taslağı Kaldır</button></div>
    <input type="hidden" name="yt_delete[]" value="0" class="delete-flag">
    <div class="yt-admin-grid"><div><div class="form-row"><label class="fld-label">Video URL</label><input class="fld" name="yt_url[]" placeholder="https://www.youtube.com/watch?v=..." data-yt-url></div>
    <div class="form-row"><label class="fld-label">Başlık (opsiyonel)</label><input class="fld" name="yt_title[]"></div><div class="yt-admin-meta">YouTube bağlantısını girince sağdaki küçük resim otomatik güncellenir.</div></div><div class="yt-admin-preview yt-preview-empty" data-yt-preview><div class="yt-preview-placeholder"><?php echo icon('Youtube'); ?><span>Video bağlantısını girin</span><small>Önizleme burada görünecek</small></div></div></div>
  </div>
</template>


<script>
(function(){
 document.querySelectorAll('[data-tab-jump]').forEach(function(b){b.addEventListener('click',function(e){e.preventDefault();window.location.href='?tab='+encodeURIComponent(b.getAttribute('data-tab-jump')||'genel');});});
 const modal=document.getElementById('ytAdminModal'), frame=document.getElementById('ytAdminModalFrame');
 function idFromUrl(v){const u=String(v||'').trim();if(/^[A-Za-z0-9_-]{11}$/.test(u))return u;for(const re of [/[?&]v=([A-Za-z0-9_-]{11})/,/youtu\.be\/([A-Za-z0-9_-]{11})/,/\/(?:shorts|embed|live)\/([A-Za-z0-9_-]{11})/]){const m=u.match(re);if(m)return m[1];}return '';}
 function render(w){if(!w)return;const i=w.querySelector('[data-yt-url]'),b=w.querySelector('[data-yt-preview]');if(!i||!b)return;const vid=idFromUrl(i.value);b.dataset.videoId=vid;if(!vid){b.classList.add('yt-preview-empty');b.innerHTML='<div class="yt-preview-placeholder"><span>Video bağlantısını girin</span><small>Önizleme burada görünecek</small></div>';return;}b.classList.remove('yt-preview-empty');b.innerHTML='<img src="https://i.ytimg.com/vi/'+encodeURIComponent(vid)+'/hqdefault.jpg" alt="YouTube önizleme" loading="lazy"><button type="button" class="yt-admin-play" data-yt-preview-open data-video-id="'+vid+'"><span><?php echo icon('Play'); ?></span>Önizle</button>';}
 function open(vid,title){if(!modal||!frame||!vid)return;const safe=String(title||'YouTube önizleme').replace(/[&<>"']/g,function(c){return ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'})[c];});modal.classList.add('open');frame.innerHTML='<iframe src="https://www.youtube.com/embed/'+encodeURIComponent(vid)+'?autoplay=1&rel=0&playsinline=1" title="'+safe+'" loading="eager" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share; fullscreen" referrerpolicy="strict-origin-when-cross-origin" allowfullscreen></iframe>';}
 function close(){if(modal){modal.classList.remove('open');}if(frame)frame.innerHTML='';}
 document.querySelectorAll('[data-yt-url]').forEach(function(i){i.addEventListener('input',function(){render(i.closest('.youtube-admin-item'));});render(i.closest('.youtube-admin-item'));});
 document.addEventListener('click',function(e){const btn=e.target.closest('[data-yt-preview-open]');if(btn){e.preventDefault();const card=btn.closest('.youtube-admin-item');const t=card&&card.querySelector('[name="yt_title[]"]');open(btn.getAttribute('data-video-id')||'',t?t.value:'YouTube önizleme');}if(e.target.closest('[data-yt-admin-close]'))close();});
 document.addEventListener('keydown',function(e){if(e.key==='Escape')close();});
 document.addEventListener('click',function(e){const jump=e.target.closest('[data-tab-jump]');if(jump){const tab=jump.getAttribute('data-tab-jump');const btn=document.querySelector('.admin-tab[data-tab="'+tab+'"]');if(btn)btn.click();}});
 window.__renderYoutubePreview=render;
})();
</script>

<div class="yt-modal" id="ytAdminModal" role="dialog" aria-modal="true"><div class="yt-modal-inner"><button type="button" class="yt-close" data-yt-admin-close aria-label="Kapat"><?php echo icon('X'); ?>Kapat</button><div class="yt-frame" id="ytAdminModalFrame"></div></div></div>

<script>
(function(){
  const active = <?php echo json_encode($activeTab); ?>;
  const tabs = document.querySelectorAll('.admin-tab');
  const panels = document.querySelectorAll('.admin-panel');
  function show(tab){
    tabs.forEach(t => t.classList.toggle('active', t.dataset.tab === tab));
    panels.forEach(p => p.classList.toggle('active', p.id === 'panel-' + tab));
    try { history.replaceState(null,'','?tab=' + tab); } catch(e) {}
  }
  tabs.forEach(t => t.addEventListener('click', () => { show(t.dataset.tab); window.scrollTo({top:0,behavior:'smooth'}); }));
  show(active);
})();
</script>


<script>
(function(){
  const csrf = <?php echo json_encode($tok); ?>;
  const maxFile = 25 * 1024 * 1024;

  function upload(file, callback, statusEl){
    if(!file) return;
    if(file.size > maxFile){ if(statusEl) statusEl.textContent = 'Dosya 25 MB sınırını aşıyor.'; return; }
    const fd = new FormData();
    fd.append('file',file); fd.append('csrf',csrf);
    if(statusEl) statusEl.textContent='Yükleniyor...';
    fetch('upload.php',{method:'POST',body:fd,headers:{'X-CSRF':csrf}})
      .then(r => r.json().catch(()=>({ok:false,error:'Sunucu yanıtı okunamadı.'})))
      .then(d => { if(d && d.ok){ if(statusEl) statusEl.textContent='Yüklendi ✓'; callback(d); } else if(statusEl){ statusEl.textContent=d && d.error ? d.error : 'Yükleme başarısız.'; } })
      .catch(()=>{ if(statusEl) statusEl.textContent='Yükleme başarısız.'; });
  }

  function renderDocs(wrap){
    const list = wrap.querySelector('[data-docs-list]');
    const hidden = wrap.querySelector('[data-docs-json]');
    if(!list || !hidden) return;
    let arr=[];
    try{ arr=JSON.parse(hidden.value||'[]'); }catch(e){ arr=[]; }
    if(!Array.isArray(arr)) arr=[];
    list.innerHTML='';
    arr.forEach((doc,idx)=>{
      const row=document.createElement('div'); row.className='doc-item';
      const a=document.createElement('a'); a.href=doc.url; a.target='_blank'; a.rel='noopener'; a.className='doc-name'; a.textContent=doc.name||'Belge';
      const del=document.createElement('button'); del.type='button'; del.className='doc-del'; del.textContent='Kaldır';
      del.addEventListener('click',()=>{ arr.splice(idx,1); hidden.value=JSON.stringify(arr); renderDocs(wrap); });
      row.appendChild(a); row.appendChild(del); list.appendChild(row);
    });
  }

  document.querySelectorAll('[data-docs]').forEach(renderDocs);

  document.addEventListener('change', function(e){
    const el=e.target;
    if(el.matches('[data-upload-input]')){
      const wrap=el.closest('[data-upload]'); if(!wrap) return;
      const target=wrap.querySelector('[data-upload-target]');
      const status=wrap.querySelector('[data-upload-status]');
      const prev=wrap.querySelector('[data-upload-preview]');
      upload(el.files && el.files[0], d=>{ if(target) target.value=d.url; if(prev){ prev.src=d.url; prev.hidden=false; prev.style.display='block'; } const empty=wrap.querySelector('.asset-preview-empty'); if(empty) empty.hidden=true; }, status);
      el.value='';
    }
    if(el.matches('[data-append-input]')){
      const wrap=el.closest('[data-append]'); if(!wrap) return;
      const target=wrap.querySelector('[data-append-target]');
      const status=wrap.querySelector('[data-append-status]');
      upload(el.files && el.files[0], d=>{ if(target){ const cur=target.value.replace(/\s+$/,''); target.value=(cur?cur+'\n':'')+d.url; } }, status);
      el.value='';
    }
    if(el.matches('[data-docs-input]')){
      const wrap=el.closest('[data-docs]'); if(!wrap) return;
      const hidden=wrap.querySelector('[data-docs-json]');
      const status=wrap.querySelector('[data-docs-status]');
      upload(el.files && el.files[0], d=>{ let arr=[]; try{arr=JSON.parse(hidden.value||'[]');}catch(e){arr=[];} if(!Array.isArray(arr))arr=[]; arr.push({name:d.name,url:d.url}); hidden.value=JSON.stringify(arr); renderDocs(wrap); }, status);
      el.value='';
    }
  });

  function bindDelete(card){
    if(!card || card.dataset.deleteBound==='1') return;
    const button=card.querySelector('.managed-delete'); if(!button) return;
    card.dataset.deleteBound='1';
    button.addEventListener('click',()=>{
      const existing=button.dataset.existing==='1';
      const titleInput=card.querySelector('input[name$="_title[]"],input[name="p_title[]"],textarea[name="paragraph_content[]"]');
      const title=titleInput && titleInput.value.trim() ? titleInput.value.trim() : (existing?'Bu kayıt':'Bu taslak');
      const ok=window.confirm(existing ? '"'+title+'" kaydını silmek istediğinize emin misiniz?\n\nKaydet butonuna bastığınızda silinecek.' : 'Bu taslağı kaldırmak istediğinize emin misiniz?');
      if(!ok) return;
      const flag=card.querySelector('.delete-flag'); if(flag) flag.value='1';
      card.style.display='none';
    });
  }

  document.querySelectorAll('.managed-item').forEach(bindDelete);

  document.querySelectorAll('.js-add').forEach(button=>{
    button.addEventListener('click',()=>{
      const template=document.getElementById(button.dataset.template);
      const target=document.getElementById(button.dataset.target);
      if(!template || !target) return;
      const fragment=template.content.cloneNode(true);
      target.appendChild(fragment);
      const card=target.lastElementChild; card.querySelectorAll('[data-yt-url]').forEach(function(i){i.addEventListener('input',function(){if(window.__renderYoutubePreview)window.__renderYoutubePreview(i.closest('.youtube-admin-item'));});if(window.__renderYoutubePreview)window.__renderYoutubePreview(i.closest('.youtube-admin-item'));});
      bindDelete(card);
      card.querySelectorAll('[data-docs]').forEach(renderDocs);
      const focus=card.querySelector('input:not([type="hidden"]),textarea');
      if(focus) focus.focus();
      card.scrollIntoView({behavior:'smooth',block:'center'});
    });
  });
})();
</script>
<script>
(function(){
  'use strict';

  /* Yalnızca serbest metin alanları. URL/tarih/konum/e-posta/görsel/belge/rozet alanları özellikle dışarıda. */
  var RICH_NAMES = new Set([
    'hero_title','hero_subtitle','hero_about','contact_description','footer_text',
    'about_eyebrow','about_title','about_description','paragraph_content[]','h_title[]','h_text[]',
    'projects_eyebrow','projects_title','projects_description','p_badge[]','p_title[]','p_desc[]','p_award[]',
    'theater_eyebrow','theater_title','theater_description','td_title[]','td_desc[]','tw_title[]','tw_desc[]',
    'academic_eyebrow','academic_title','academic_description','ab_title[]','ab_desc[]','at_title[]','at_desc[]','am_title[]','am_desc[]',
    'events_eyebrow','events_title','events_description','e_title[]','e_desc[]',
    'youtube_eyebrow','youtube_title','youtube_description','yt_title[]'
  ]);

  function isRichField(el){
    return !!(el && (el.matches('textarea.fld') || (el.matches('input.fld') && (!el.type || el.type === 'text'))) && RICH_NAMES.has(el.name));
  }

  function esc(s){
    return String(s).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;').replace(/'/g,'&#39;');
  }

  function initialHtml(value){
    value=String(value||'');
    if(/<\/?[a-z][\s\S]*>/i.test(value)) return value;
    return esc(value).replace(/\r\n|\r|\n/g,'<br>');
  }

  function saveSelection(ed){
    var sel=window.getSelection();
    if(!sel || !sel.rangeCount) return;
    var range=sel.getRangeAt(0);
    if(ed.contains(range.commonAncestorContainer)){ ed._savedRange=range.cloneRange(); }
  }

  function restoreSelection(ed){
    if(!ed._savedRange) return;
    var sel=window.getSelection();
    sel.removeAllRanges();
    sel.addRange(ed._savedRange);
  }

  function sync(ed){
    var source=ed._richSource;
    if(!source) return;
    source.value=ed.innerHTML;
    source.dispatchEvent(new Event('input',{bubbles:true}));
  }

  function command(ed,cmd,value){
    ed.focus();
    restoreSelection(ed);
    try{document.execCommand(cmd,false,value===undefined?null:value);}catch(e){}
    saveSelection(ed);
    sync(ed);
    updateState(ed);
  }

  function makeButton(title,label,cmd,ed){
    var b=document.createElement('button');
    b.type='button'; b.title=title; b.setAttribute('aria-label',title); b.textContent=label;
    b.className='rich-tool-button'; b.dataset.cmd=cmd;
    b.addEventListener('mousedown',function(e){e.preventDefault();saveSelection(ed);});
    b.addEventListener('click',function(){command(ed,cmd);});
    return b;
  }

  function sep(){var s=document.createElement('span');s.className='rich-sep';return s;}

  var richColorEventsBound = false;
  function closeRichColorPopovers(){
    document.querySelectorAll('.rich-color-popover.is-open').forEach(function(panel){
      panel.classList.remove('is-open');
      panel.hidden = true;
      var trigger = panel._richTrigger;
      if (trigger) trigger.setAttribute('aria-expanded','false');
    });
  }
  function positionRichColorPopover(panel){
    if (!panel || panel.hidden) return;
    var trigger = panel._richTrigger;
    if (!trigger || !trigger.isConnected) return;
    var rect = trigger.getBoundingClientRect();
    var width = panel.offsetWidth || 286;
    var height = panel.offsetHeight || 250;
    var left = Math.max(12, Math.min(window.innerWidth - width - 12, rect.left));
    var top = rect.bottom + 10;
    if (top + height > window.innerHeight - 12 && rect.top - height - 10 > 12) top = rect.top - height - 10;
    top = Math.max(12, Math.min(window.innerHeight - height - 12, top));
    panel.style.left = left + 'px';
    panel.style.top = top + 'px';
  }
  var richSelectEventsBound=false;
  function closeRichSelectPopovers(){
    document.querySelectorAll('.rich-select-popover.is-open').forEach(function(panel){
      panel.classList.remove('is-open'); panel.hidden=true;
      if(panel._richTrigger) panel._richTrigger.setAttribute('aria-expanded','false');
    });
  }
  function positionRichSelectPopover(panel){
    if(!panel||panel.hidden)return;
    var trigger=panel._richTrigger; if(!trigger||!trigger.isConnected)return;
    var rect=trigger.getBoundingClientRect(),width=panel.offsetWidth||220,height=panel.offsetHeight||240;
    var left=Math.max(12,Math.min(window.innerWidth-width-12,rect.left));
    var top=rect.bottom+8;
    if(top+height>window.innerHeight-12&&rect.top-height-8>12)top=rect.top-height-8;
    top=Math.max(12,Math.min(window.innerHeight-height-12,top));
    panel.style.left=left+'px';panel.style.top=top+'px';panel.style.minWidth=Math.max(rect.width,180)+'px';
  }
  function bindRichSelectEvents(){
    if(richSelectEventsBound)return;richSelectEventsBound=true;
    document.addEventListener('pointerdown',function(event){
      if(event.target.closest&& (event.target.closest('.rich-select-popover')||event.target.closest('.rich-select-control')))return;
      closeRichSelectPopovers();
    },true);
    document.addEventListener('keydown',function(event){if(event.key==='Escape')closeRichSelectPopovers();});
    window.addEventListener('resize',function(){document.querySelectorAll('.rich-select-popover.is-open').forEach(positionRichSelectPopover);});
    window.addEventListener('scroll',function(){document.querySelectorAll('.rich-select-popover.is-open').forEach(positionRichSelectPopover);},true);
  }

  function bindRichColorEvents(){
    if (richColorEventsBound) return;
    richColorEventsBound = true;
    document.addEventListener('pointerdown',function(event){
      if (event.target.closest && (event.target.closest('.rich-color-popover') || event.target.closest('.rich-color-control') || event.target.closest('.rich-select-popover') || event.target.closest('.rich-select-control'))) return;
      closeRichColorPopovers();
    },true);
    document.addEventListener('keydown',function(event){ if(event.key==='Escape') closeRichColorPopovers(); });
    window.addEventListener('resize',function(){ document.querySelectorAll('.rich-color-popover.is-open').forEach(positionRichColorPopover); });
    window.addEventListener('scroll',function(){ document.querySelectorAll('.rich-color-popover.is-open').forEach(positionRichColorPopover); },true);
  }
  function colorControl(ed, type, label, initial, palette){
    bindRichColorEvents();
    var wrap=document.createElement('div');
    wrap.className='rich-color-control';
    wrap.dataset.colorType=type;

    var trigger=document.createElement('button');
    trigger.type='button';
    trigger.className='rich-color-trigger';
    trigger.title=label+' rengi: '+initial.toUpperCase();
    trigger.setAttribute('aria-label',label+' rengini seç');
    trigger.setAttribute('aria-expanded','false');
    trigger.setAttribute('aria-haspopup','dialog');

    var chip=document.createElement('span');
    chip.className='rich-color-chip';
    chip.style.backgroundColor=initial;
    var copy=document.createElement('span'); copy.className='rich-color-copy';
    var name=document.createElement('span'); name.className='rich-color-name'; name.textContent=label;
    var hex=document.createElement('code'); hex.className='rich-color-hex'; hex.textContent=initial.toUpperCase();
    copy.appendChild(name); copy.appendChild(hex);
    var caret=document.createElement('span'); caret.className='rich-color-caret'; caret.textContent='⌄';
    trigger.appendChild(chip); trigger.appendChild(copy); trigger.appendChild(caret);

    var panel=document.createElement('div');
    panel.className='rich-color-popover'; panel.hidden=true;
    panel.setAttribute('role','dialog'); panel.setAttribute('aria-label',label+' renk paleti');
    panel._richTrigger=trigger;

    var header=document.createElement('div'); header.className='rich-color-popover-head';
    var heading=document.createElement('div'); heading.className='rich-color-popover-title'; heading.textContent=label+' seçimi';
    var close=document.createElement('button'); close.type='button'; close.className='rich-color-close'; close.setAttribute('aria-label','Renk paletini kapat'); close.textContent='×';
    close.addEventListener('click',function(){ closeRichColorPopovers(); });
    header.appendChild(heading); header.appendChild(close); panel.appendChild(header);

    var chosen=document.createElement('div'); chosen.className='rich-color-current';
    var chosenChip=document.createElement('span'); chosenChip.className='rich-color-current-chip'; chosenChip.style.backgroundColor=initial;
    var chosenCopy=document.createElement('span'); chosenCopy.className='rich-color-current-copy';
    var chosenCaption=document.createElement('small'); chosenCaption.textContent='Seçili renk';
    var chosenValue=document.createElement('strong'); chosenValue.textContent=initial.toUpperCase();
    chosenCopy.appendChild(chosenCaption); chosenCopy.appendChild(chosenValue);
    chosen.appendChild(chosenChip); chosen.appendChild(chosenCopy); panel.appendChild(chosen);

    var grid=document.createElement('div'); grid.className='rich-color-grid';
    palette.forEach(function(value){
      var sw=document.createElement('button'); sw.type='button'; sw.className='rich-color-swatch';
      sw.style.setProperty('--swatch-color',value); sw.style.backgroundColor=value; sw.title=value.toUpperCase();
      sw.setAttribute('aria-label',value.toUpperCase()); sw.dataset.color=value;
      if(value.toLowerCase()===initial.toLowerCase()) sw.classList.add('selected');
      sw.addEventListener('mousedown',function(e){e.preventDefault();saveSelection(ed);});
      sw.addEventListener('click',function(){apply(value);});
      grid.appendChild(sw);
    });
    panel.appendChild(grid);

    var bottom=document.createElement('div'); bottom.className='rich-color-popover-bottom';
    var customLabel=document.createElement('label'); customLabel.className='rich-color-custom';
    var customText=document.createElement('span'); customText.textContent='Özel renk';
    var custom=document.createElement('input'); custom.type='color'; custom.value=initial; custom.title='Özel renk seç'; custom.setAttribute('aria-label','Özel renk seç');
    custom.addEventListener('mousedown',function(e){e.stopPropagation();saveSelection(ed);});
    custom.addEventListener('input',function(){updatePreview(custom.value);});
    custom.addEventListener('change',function(){apply(custom.value);});
    customLabel.appendChild(customText); customLabel.appendChild(custom);
    var reset=document.createElement('button'); reset.type='button'; reset.className='rich-color-reset';
    reset.textContent=type==='highlight'?'Vurguyu kaldır':'Varsayılan';
    reset.addEventListener('mousedown',function(e){e.preventDefault();saveSelection(ed);});
    reset.addEventListener('click',function(){
      if(type==='highlight'){
        ed.focus(); restoreSelection(ed);
        try{document.execCommand('hiliteColor',false,'transparent');}catch(e){try{document.execCommand('backColor',false,'transparent');}catch(x){}}
        saveSelection(ed); sync(ed); updateState(ed); closeRichColorPopovers();
      } else {
        apply(document.documentElement.getAttribute('data-cp-theme')==='light'?'#20364d':'#f1eee8');
      }
    });
    bottom.appendChild(customLabel); bottom.appendChild(reset); panel.appendChild(bottom);

    function updatePreview(value){
      value=String(value||initial).toLowerCase();
      chip.style.backgroundColor=value; chosenChip.style.backgroundColor=value;
      hex.textContent=value.toUpperCase(); chosenValue.textContent=value.toUpperCase();
      trigger.title=label+' rengi: '+value.toUpperCase();
      panel.querySelectorAll('.rich-color-swatch').forEach(function(sw){sw.classList.toggle('selected',sw.dataset.color.toLowerCase()===value);});
    }
    function apply(value){
      value=String(value||initial).toLowerCase(); updatePreview(value);
      custom.value=value; closeRichColorPopovers();
      command(ed,type==='text'?'foreColor':'hiliteColor',value);
    }
    trigger.addEventListener('mousedown',function(e){e.preventDefault();saveSelection(ed);});
    trigger.addEventListener('click',function(){
      var opening=!panel.classList.contains('is-open'); closeRichColorPopovers();
      if(!opening) return;
      if(!panel.isConnected) document.body.appendChild(panel);
      panel.hidden=false; panel.classList.add('is-open'); trigger.setAttribute('aria-expanded','true');
      requestAnimationFrame(function(){positionRichColorPopover(panel);});
    });
    wrap.appendChild(trigger);
    return wrap;
  }

  function toolbar(ed, compact){
    var bar=document.createElement('div'); bar.className='rich-editor-toolbar'+(compact?' rich-editor-toolbar-compact':'');
    function group(name){var g=document.createElement('div');g.className='rich-tool-group';g.setAttribute('aria-label',name);bar.appendChild(g);return g;}
    function makeSelect(title,className,choices,callback){
      bindRichSelectEvents();
      var wrap=document.createElement('div'); wrap.className='rich-select-control '+className+'-control';
      var trigger=document.createElement('button'); trigger.type='button'; trigger.className='rich-select-trigger '+className;
      trigger.title=title; trigger.setAttribute('aria-label',title); trigger.setAttribute('aria-haspopup','listbox'); trigger.setAttribute('aria-expanded','false');
      var current=choices[0]||['',title]; trigger.dataset.value=current[0]; trigger.textContent=current[1];
      var panel=document.createElement('div'); panel.className='rich-select-popover'; panel.hidden=true; panel.setAttribute('role','listbox'); panel.setAttribute('aria-label',title);
      panel._richTrigger=trigger;
      choices.forEach(function(choice){
        var option=document.createElement('button'); option.type='button'; option.className='rich-select-option';
        option.setAttribute('role','option'); option.setAttribute('aria-selected',choice[0]===current[0]?'true':'false');
        option.dataset.value=choice[0]; option.textContent=choice[1];
        if(choice[2]) option.style.fontFamily=choice[2];
        option.addEventListener('mousedown',function(e){e.preventDefault();saveSelection(ed);});
        option.addEventListener('click',function(){
          trigger.dataset.value=choice[0]; trigger.textContent=choice[1];
          panel.querySelectorAll('.rich-select-option').forEach(function(item){item.setAttribute('aria-selected',item===option?'true':'false');});
          closeRichSelectPopovers();
          if(choice[0]!=='') callback(choice[0]);
          trigger.focus({preventScroll:true});
        });
        panel.appendChild(option);
      });
      trigger.addEventListener('mousedown',function(e){e.preventDefault();saveSelection(ed);});
      trigger.addEventListener('click',function(){
        var opening=panel.hidden; closeRichSelectPopovers(); closeRichColorPopovers();
        if(!opening) return;
        if(!panel.isConnected) document.body.appendChild(panel);
        panel.hidden=false; panel.classList.add('is-open'); trigger.setAttribute('aria-expanded','true');
        requestAnimationFrame(function(){positionRichSelectPopover(panel);});
      });
      trigger.addEventListener('keydown',function(e){
        if(e.key==='ArrowDown'||e.key==='Enter'||e.key===' '){e.preventDefault();trigger.click();var first=panel.querySelector('.rich-select-option');if(first)first.focus();}
      });
      wrap.appendChild(trigger); return wrap;
    }
    var history=group('Düzenleme geçmişi');
    history.appendChild(makeButton('Geri al','↶','undo',ed));
    history.appendChild(makeButton('İleri al','↷','redo',ed));

    var typography=group('Yazı tipi ve boyutu');
    var fonts=[
      ['Inter','Inter','Inter'],['DM Sans','DM Sans','DM Sans'],['Plus Jakarta Sans','Plus Jakarta Sans','Plus Jakarta Sans'],
      ['Roboto','Roboto','Roboto'],['Open Sans','Open Sans','Open Sans'],['Lato','Lato','Lato'],['Montserrat','Montserrat','Montserrat'],
      ['Poppins','Poppins','Poppins'],['Nunito','Nunito','Nunito'],['Arial','Arial','Arial'],['Helvetica','Helvetica','Helvetica'],
      ['Verdana','Verdana','Verdana'],['Tahoma','Tahoma','Tahoma'],['Trebuchet MS','Trebuchet MS','Trebuchet MS'],
      ['Georgia','Georgia','Georgia'],['Times New Roman','Times New Roman','Times New Roman'],['Palatino Linotype','Palatino','Palatino Linotype'],
      ['Garamond','Garamond','Garamond'],['Courier New','Courier New','Courier New'],['Consolas','Consolas','Consolas']
    ];
    var fontChoices=[['','Yazı tipi']].concat(fonts);
    typography.appendChild(makeSelect('Yazı tipi','rich-select-font',fontChoices,function(v){command(ed,'fontName',v);}));
    var sizes=[11,12,13,14,15,16,18,20,22,24,28,32,36,42,48];
    typography.appendChild(makeSelect('Yazı boyutu','rich-select-size',[['','Boyut']].concat(sizes.map(function(n){return[String(n),n+' px'];})),function(v){
      ed.focus(); restoreSelection(ed);
      try{document.execCommand('styleWithCSS',false,false);document.execCommand('fontSize',false,'7');}catch(e){}
      ed.querySelectorAll('font[size="7"]').forEach(function(node){var span=document.createElement('span');span.style.fontSize=parseInt(v,10)+'px';while(node.firstChild)span.appendChild(node.firstChild);node.parentNode.replaceChild(span,node);});
      saveSelection(ed);sync(ed);updateState(ed);
    }));

    if(!compact){
      var format=group('Paragraf biçimi');
      format.appendChild(makeSelect('Paragraf biçimi','rich-select-format',[
        ['p','Paragraf'],['h1','Başlık 1'],['h2','Başlık 2'],['h3','Başlık 3'],['h4','Başlık 4'],['blockquote','Alıntı'],['pre','Kod']
      ],function(v){command(ed,'formatBlock',v);}));
    }

    var emphasis=group('Metin biçimi');
    [['Kalın','B','bold'],['İtalik','I','italic'],['Altı çizili','U','underline'],['Üstü çizili','S','strikeThrough']].forEach(function(x){
      var b=makeButton(x[0],x[1],x[2],ed);b.classList.add('rich-format-button');
      if(x[2]==='italic')b.style.fontStyle='italic';if(x[2]==='underline')b.style.textDecoration='underline';if(x[2]==='strikeThrough')b.style.textDecoration='line-through';
      emphasis.appendChild(b);
    });
    if(!compact){
      var align=group('Metin hizalama');
      [['Sola hizala','≡','justifyLeft'],['Ortala','☷','justifyCenter'],['Sağa hizala','≡','justifyRight'],['İki yana yasla','☰','justifyFull']].forEach(function(x){align.appendChild(makeButton(x[0],x[1],x[2],ed));});
      var lists=group('Listeler ve girinti');
      lists.appendChild(makeButton('Madde işaretli liste','•','insertUnorderedList',ed));
      lists.appendChild(makeButton('Numaralı liste','1.','insertOrderedList',ed));
      lists.appendChild(makeButton('Girintiyi artır','⇥','indent',ed));
      lists.appendChild(makeButton('Girintiyi azalt','⇤','outdent',ed));
      lists.appendChild(makeButton('Üst simge','x²','superscript',ed));
      lists.appendChild(makeButton('Alt simge','x₂','subscript',ed));
    }
    var links=group('Bağlantılar');
    var link=document.createElement('button');link.type='button';link.className='rich-tool-button';link.title='Bağlantı ekle';link.setAttribute('aria-label','Bağlantı ekle');link.textContent='↗';
    link.addEventListener('mousedown',function(e){e.preventDefault();saveSelection(ed);});
    link.addEventListener('click',function(e){e.preventDefault();ed.focus();restoreSelection(ed);var u=window.prompt('Bağlantı adresi:','https://');if(u===null)return;u=u.trim();if(!u)return;if(!/^(https?:|mailto:|tel:)/i.test(u))u='https://'+u;try{document.execCommand('createLink',false,u);}catch(x){}sync(ed);saveSelection(ed);});
    links.appendChild(link); links.appendChild(makeButton('Bağlantıyı kaldır','⛓','unlink',ed));
    var colors=group('Renk ayarları'); colors.classList.add('rich-color-group');
    var dark=document.documentElement.getAttribute('data-cp-theme')!=='light';
    var textPalette=['#F8FAFC','#E7E5E4','#D6D3D1','#A8A29E','#78716C','#57534E','#292524','#111827','#1D4ED8','#2563EB','#0F766E','#15803D','#65A30D','#A16207','#B45309','#C2410C','#B91C1C','#BE185D','#7E22CE','#6D28D9','#4338CA','#0E7490','#155E75','#854D0E','#92400E','#ffffff','#000000'];
    var highlightPalette=['#FFF1A8','#FFE3C2','#FFDAD6','#FCE7F3','#FBCFE8','#E9D5FF','#DDD6FE','#DBEAFE','#BFDBFE','#CFFAFE','#CCFBF1','#D1FAE5','#DCFCE7','#ECFCCB','#FEF3C7','#FDE68A','#E2E8F0','#FFFFFF'];
    colors.appendChild(colorControl(ed,'text','Metin',dark?'#F1EEE8':'#20364D',textPalette));
    colors.appendChild(colorControl(ed,'highlight','Vurgu','#FFE09A',highlightPalette));
    if(!compact){
      var more=group('Diğer işlemler');more.appendChild(makeButton('Yatay çizgi','―','insertHorizontalRule',ed));
      var clear=makeButton('Tüm biçimlendirmeyi temizle','Tx','removeFormat',ed);more.appendChild(clear);
    }
    return bar;
  }

  function updateState(ed){
    if(!ed._richToolbar)return;
    ed._richToolbar.querySelectorAll('[data-cmd]').forEach(function(button){
      var active=false; try{active=document.queryCommandState(button.dataset.cmd);}catch(e){}
      button.classList.toggle('is-active',!!active);
      button.setAttribute('aria-pressed',active?'true':'false');
    });
  }

  function enhance(source){
    if(!isRichField(source) || source.dataset.richReady==='1')return;
    source.dataset.richReady='1';source.classList.add('rich-source');
    var compact=source.tagName==='INPUT';
    var wrap=document.createElement('div');wrap.className='rich-editor-wrap'+(compact?' rich-editor-inline-wrap':'');
    var ed=document.createElement('div');ed.className='rich-editor-content'+(compact?' rich-inline-content':'');ed.contentEditable='true';ed.setAttribute('spellcheck','true');
    ed.dataset.placeholder=source.getAttribute('placeholder')||'Metninizi yazın...';ed.innerHTML=initialHtml(source.value);ed._richSource=source;ed._richCompact=compact;
    var bar=toolbar(ed,compact);ed._richToolbar=bar;wrap.appendChild(bar);wrap.appendChild(ed);
    source.parentNode.insertBefore(wrap,source);source.style.display='none';
    ed.addEventListener('input',function(){sync(ed);});
    ed.addEventListener('keyup',function(){saveSelection(ed);});
    ed.addEventListener('mouseup',function(){saveSelection(ed);});
    ed.addEventListener('focus',function(){saveSelection(ed);});
    ed.addEventListener('blur',function(){sync(ed);});
    ed.addEventListener('keydown',function(e){if(compact && e.key==='Enter'){e.preventDefault();}});
    ed.addEventListener('paste',function(e){
      if(!compact)return;
      e.preventDefault();var txt=(e.clipboardData||window.clipboardData).getData('text/plain');
      try{document.execCommand('insertText',false,txt.replace(/[\r\n]+/g,' '));}catch(x){}
      sync(ed);
    });
  }

  function scan(root){(root||document).querySelectorAll('textarea.fld,input.fld').forEach(enhance);}
  scan(document);
  new MutationObserver(function(ms){ms.forEach(function(m){m.addedNodes.forEach(function(n){if(n.nodeType===1)scan(n);});});}).observe(document.body,{childList:true,subtree:true});
  document.addEventListener('submit',function(){closeRichColorPopovers();},true);
  document.addEventListener('submit',function(){document.querySelectorAll('.rich-editor-content').forEach(sync);},true);
})();
</script>
<script src="content-redesign.js?v=10.0.1"></script>
<?php cp_layout_end(); ?>
