<?php
// eve-github.php - VERSI GITHUB ACTIONS
// Jalan di Github, bukan di defira lagi
// Alur: fetch.js (browser) -> raw.m3u -> eve-github.php -> rama1.m3u
// Hasil: https://raw.githubusercontent.com/USERNAME-KAMU/NAMA-REPO/main/rama1.m3u

error_reporting(E_ALL);
ini_set('display_errors', 1);
set_time_limit(120);

$SOURCE_FILE = __DIR__ . "/raw.m3u";
$OUTPUT_FILE = __DIR__ . "/p/anuu";

$NAMA_KATEGORI = "LIVE EVENT";
$LOGO_LAMA_DOMAIN = "generate_vs.php";
$LOGO_BARU_BASE = "https://defira.my.id/logox/buat3.php";
$PREFIX_BARU = "[ 🟢 LIVE ] ";
$PREFIX_LAMA_LIST = [
    "🔴 [Live] ", "🔴 [LIVE] ", "🔴 [Live]", "🔴[Live] ",
    "[Live] ", "[LIVE] ", "🔴 LIVE ", "[🔴 LIVE ] ", "🔴 Live ", "🔴 ", "● LIVE ",
    "[ 🟢 LIVE ] ", "[🟢 LIVE] ",
    "⏳ [UPCOMING] ", "⏳ [Upcoming] ", "⏳ UPCOMING ", "⏳ ", "[UPCOMING] ", "[Upcoming] ",
];
$LOGO_DEFAULT = "https://defira.my.id/sett/ev-kecil.webp";

$LOGO_PER_GROUP = [
    'snooker'    => 'https://defira.my.id/sett/ev-kecil.webp',
    'basket'     => 'https://defira.my.id/sett/ev-kecil.webp',
    'basketball' => 'https://defira.my.id/sett/ev-kecil.webp',
    'motorsport' => 'https://defira.my.id/sett/ev-kecil.webp',
    'motogp'     => 'https://images.seeklogo.com/logo-png/9/1/motogp-logo-png_seeklogo-95111.png',
    'f1'         => 'https://defira.my.id/sett/ev-kecil.webpg',
    'kickboxing' => 'https://defira.my.id/sett/ev-kecil.webp',
    'boxing'     => 'https://defira.my.id/sett/ev-kecil.webp',
    'hoki'       => 'https://defira.my.id/sett/ev-kecil.webpg',
    'hockey'     => 'https://defira.my.id/sett/ev-kecil.webp',
    'voli'       => 'https://defira.my.id/sett/ev-kecil.webp',
    'volleyball' => 'https://defira.my.id/sett/ev-kecil.webp',
    'kriket'     => 'https://defira.my.id/sett/ev-kecil.webp',
    'cricket'    => 'https://defira.my.id/sett/ev-kecil.webp',
    'golf'       => 'https://defira.my.id/sett/ev-kecil.webp',
    'baseball'   => 'https://defira.my.id/sett/ev-kecil.webp',
    'padel'      => 'https://defira.my.id/sett/ev-kecil.webp',
    'handball'   => 'https://defira.my.id/sett/ev-kecil.webp',
    'umum'       => 'https://defira.my.id/sett/ev-kecil.webp',
];

function logo_dari_group($group_title) {
    global $LOGO_PER_GROUP;
    if (!$group_title) return null;
    $g = strtolower(trim($group_title));
    $g_bersih = trim(preg_replace('/[^a-z ]/i', ' ', $g));
    $g_bersih = trim(preg_replace('/\s+/', ' ', $g_bersih));
    if (isset($LOGO_PER_GROUP[$g_bersih])) return $LOGO_PER_GROUP[$g_bersih];
    foreach ($LOGO_PER_GROUP as $kunci => $logo) {
        if ($kunci !== '' && strpos($g_bersih, $kunci) !== false) return $logo;
    }
    return null;
}

$SIARAN_PERTAMA_EXTINF = '#EXTINF:-1 tvg-id="" tvg-name="Donasi ++" tvg-logo="https://static.vecteezy.com/system/resources/previews/054/224/335/non_2x/charity-icon-colored-outline-icon-style-hand-giving-money-icon-related-to-donation-and-charity-donation-elements-illustration-vector.jpg" group-title="LIVE EVENT",Donasi ++';
$SIARAN_PERTAMA_URL = 'https://github.com/rohmanabdu/cloudd/raw/refs/heads/main/awal.mp4';

echo "Mulai update Github...\nSource file: $SOURCE_FILE\nKategori output: $NAMA_KATEGORI\n";

function bersihin_nama_tim($nama) {
    $nama = trim((string)$nama);
    if ($nama === '') return '';
    if (strpos($nama, 'http') === 0) {
        if (strpos($nama, 'logos1.') !== false || strpos($nama, 'tcpwe') !== false) { $pos = strpos($nama, '?'); if ($pos !== false) $nama = substr($nama, 0, $pos); }
        return rtrim($nama, "?&# ");
    }
    $nama = preg_split('/\s*[•\|\:;]\s*/u', $nama)[0];
    $nama = preg_replace('/\s*\(.*?\)\s*/', ' ', $nama);
    $nama = preg_replace('/\s+-\s+(LIGA|LEAGUE|LIVE|BEIN|SPOTV|VIDIO|MOLA|ESPN|SKY|DAZN|RCTI|SCTV|INDOSIAR|CHANNEL|TV|HD|SD).*$/i', '', $nama);
    $nama = preg_replace('/\s+(LIGA|LEAGUE|CHALLENGE|DIVISION|CUP|POKAL|SERIE|BUNDESLIGA|PREMIER|LA\s+LIGA|PRIMERA).*$/i', '', $nama);
    $nama = preg_replace('/\s+(LIVE|HD|SD|FHD|4K)\s*$/i', '', $nama);
    return trim(preg_replace('/\s+/', ' ', $nama));
}
function parse_logo_lama_vs($logo_lama) {
    $logo_lama = html_entity_decode($logo_lama, ENT_QUOTES, 'UTF-8');
    $q = parse_url($logo_lama, PHP_URL_QUERY);
    if (!$q) return [null, null];
    $pos_away = strripos($q, '&away='); $pos_home = stripos($q, 'home=');
    if ($pos_home === false) return [null, null];
    $h = null; $a = null;
    if ($pos_away !== false) {
        $h = urldecode(substr($q, $pos_home + 5, $pos_away - ($pos_home + 5)));
        $a = urldecode(substr($q, $pos_away + 6));
        if (strpos($a, 'http') !== 0 && strpos($a, '&') !== false) $a = explode('&', $a)[0];
        if (strpos($a, 'http') === 0 && preg_match('/^(.*\!w\d+).*$/', $a, $m)) $a = $m[1];
    } else {
        $h = urldecode(substr($q, $pos_home + 5));
        if (stripos($h, ' VS ') !== false) { $pecah = preg_split('/\s+VS\s+/i', $h); if (count($pecah) == 2) { $h = trim($pecah[0]); $a = trim($pecah[1]); } }
    }
    return [trim($h ?? ''), trim($a ?? '')];
}
function alihin_logo($logo_lama, $home, $away) {
    global $LOGO_LAMA_DOMAIN, $LOGO_BARU_BASE, $LOGO_DEFAULT;
    $logo_lama = html_entity_decode($logo_lama ?? '', ENT_QUOTES, 'UTF-8');
    if ($logo_lama && (strpos($logo_lama, $LOGO_LAMA_DOMAIN) !== false || (strpos($logo_lama, 'home=') !== false && strpos($logo_lama, 'away=') !== false))) {
        list($h_lama, $a_lama) = parse_logo_lama_vs($logo_lama);
        $h_lama = bersihin_nama_tim($h_lama ?? ''); $a_lama = bersihin_nama_tim($a_lama ?? '');
        if ($h_lama && $a_lama && strpos($h_lama, 'http') === 0 && strpos($a_lama, 'http') === 0) return $LOGO_BARU_BASE . "?home=" . rawurlencode($h_lama) . "&away=" . rawurlencode($a_lama);
        if ($h_lama && $a_lama) return $LOGO_BARU_BASE . "?home=" . rawurlencode($h_lama) . "&away=" . rawurlencode($a_lama);
        if ($h_lama && !$a_lama && $away) return $LOGO_BARU_BASE . "?home=" . rawurlencode($h_lama) . "&away=" . rawurlencode(bersihin_nama_tim($away));
        if ($a_lama && !$h_lama && $home) return $LOGO_BARU_BASE . "?home=" . rawurlencode(bersihin_nama_tim($home)) . "&away=" . rawurlencode($a_lama);
    }
    if ($logo_lama && strpos($logo_lama, 'http') === 0 && strpos($logo_lama, 'generate_vs') === false && strpos($logo_lama, 'home=') === false) return $logo_lama;
    $home = bersihin_nama_tim($home ?? ''); $away = bersihin_nama_tim($away ?? '');
    if (!$home || !$away) return $LOGO_DEFAULT;
    return $LOGO_BARU_BASE . "?home=" . rawurlencode($home) . "&away=" . rawurlencode($away);
}
function bersihin_nama($nama) {
    global $PREFIX_LAMA_LIST;
    $nama_bersih = trim($nama); $berubah = true;
    while ($berubah) { $berubah = false; foreach ($PREFIX_LAMA_LIST as $p) { if (strpos($nama_bersih, $p) === 0) { $nama_bersih = trim(substr($nama_bersih, strlen($p))); $berubah = true; break; } } }
    $nama_bersih = preg_replace('/^\s*⏳\s*/u', '', $nama_bersih);
    $nama_bersih = preg_replace('/\s*\[UPCOMING\]\s*/i', '', $nama_bersih);
    return trim($nama_bersih);
}
function pecah_vs($nama_bersih) {
    if (preg_match('/^(.*?)\s+VS\.?\s+(.*?)$/i', $nama_bersih, $m)) { $h = trim($m[1]); $a = trim($m[2]); if ($h !== '' && $a !== '') return [bersihin_nama_tim($h), bersihin_nama_tim($a)]; }
    if (preg_match('/^(.*?)\s+\-\s+(.*?)$/u', $nama_bersih, $m)) { $h = trim($m[1]); $a = trim($m[2]); if ($h !== '' && $a !== '' && strlen($h) > 2 && strlen($a) > 2 && stripos($h, 'http') === false) return [bersihin_nama_tim($h), bersihin_nama_tim($a)]; }
    return [null, null];
}

// === BACA RAW.M3U, BUKAN LAGI CURL KE TVPLAY ===
if (!file_exists($SOURCE_FILE)) { echo "GAGAL! raw.m3u gak ada, fetch.js gagal\n"; exit(1); }
$raw = file_get_contents($SOURCE_FILE);
echo "Download OK, ".count(explode("\n",$raw))." baris\n";
if (strpos($raw, '#EXTM3U') === false) { echo "GAGAL! raw.m3u isinya bukan M3U, kemungkinan 403. File lama dipertahankan.\n"; exit(1); }

$raw = preg_replace('/^\xEF\xBB\xBF/', '', $raw); $raw = trim($raw);
$lines = explode("\n", str_replace("\r\n","\n",$raw));
while (isset($lines[0]) && trim($lines[0]) === '') array_shift($lines);
$header = (isset($lines[0]) && strpos($lines[0], '#EXTM3U') === 0) ? trim($lines[0]) : '#EXTM3U';
$new_lines = [$header]; $new_lines[] = $SIARAN_PERTAMA_EXTINF; $new_lines[] = $SIARAN_PERTAMA_URL;
$kept=0; $buang=0; $buang_upcoming=0; $logo_vs=0; $logo_group=0; $logo_default=0; $contoh=[]; $contoh_buang=[];
$i=1; $total=count($lines);

while ($i < $total) {
    $line = trim($lines[$i]);
    if (strpos($line, '#EXTINF') === 0) {
        $extra_lines=[]; $j=$i+1; $url="";
        while ($j < $total) {
            $nxt = trim($lines[$j]);
            if (strpos($nxt, '#') === 0 && strpos($nxt, '#EXTINF') !== 0) { $extra_lines[]=$lines[$j]; $j++; continue; }
            if ($nxt === "") { $j++; continue; }
            if (strpos($nxt, 'http') === 0) { $url=$nxt; $j++; break; }
            if (strpos($nxt, '#EXTINF') === 0) break;
            $extra_lines[]=$lines[$j]; $j++;
        }
        if (strpos($line, ',') !== false) { $pos=strrpos($line, ','); $atribut=substr($line,0,$pos); $nama_channel=substr($line,$pos+1); }
        else { $atribut=$line; $nama_channel=""; }
        $nama_channel = trim($nama_channel);
        $group_asli = $NAMA_KATEGORI;
        if (preg_match('/group-title="([^"]*)"/', $atribut, $gm)) $group_asli = html_entity_decode($gm[1], ENT_QUOTES, 'UTF-8');
        if (!$group_asli) $group_asli = $NAMA_KATEGORI;
        $teks_gabung = strtolower($nama_channel . ' ' . $atribut . ' ' . $group_asli . ' ' . $url);
        $teks_gabung = html_entity_decode($teks_gabung, ENT_QUOTES, 'UTF-8');
        $kata_upcoming = ['upcoming','up coming','coming soon','coming-soon','scheduled','akan datang','belum mulai','not started','will start','starts in','⏳','⌛','🕐','🕑'];
        $is_upcoming = false; $alasan_upcoming = '';
        foreach ($kata_upcoming as $kata) { if (strpos($teks_gabung, $kata) !== false) { $is_upcoming = true; $alasan_upcoming = $kata; break; } }
        if (stripos($nama_channel, '[UPCOMING]') !== false) { $is_upcoming = true; $alasan_upcoming = '[UPCOMING]'; }
        if ($is_upcoming || stripos($nama_channel, 'donasi') !== false) {
            $buang++; $buang_upcoming++;
            if (count($contoh_buang) < 10) $contoh_buang[] = "BUANG UPCOMING ($alasan_upcoming): $nama_channel | group asli: $group_asli";
            $i = $j; continue;
        }
        $ada_live = (strpos($nama_channel, '🔴') !== false || strpos($nama_channel, '🟢') !== false || stripos($nama_channel, 'live') !== false || stripos($nama_channel, '[live]') !== false || stripos($group_asli, 'live') !== false);
        $ada_vs = (stripos($nama_channel, ' vs ') !== false || stripos($nama_channel, ' vs.') !== false || preg_match('/\s\-\s/', $nama_channel));
        if (!$ada_live && !$ada_vs) {
            $buang++;
            if (count($contoh_buang) < 10) $contoh_buang[] = "BUANG BUKAN LIVE: $nama_channel | group asli: $group_asli";
            $i = $j; continue;
        }
        $nama_bersih = bersihin_nama($nama_channel);
        $nama_bersih = trim(preg_replace('/\s*\(.*?\)\s*$/', '', $nama_bersih));
        list($home, $away) = pecah_vs($nama_bersih);
        $nama_bersih_cap = function_exists('mb_strtoupper') ? mb_strtoupper($nama_bersih, 'UTF-8') : strtoupper($nama_bersih);
        $home_logo = $home; $away_logo = $away;
        if ($home_logo && strpos($home_logo, 'http') !== 0) $home_logo = function_exists('mb_strtoupper') ? mb_strtoupper($home_logo, 'UTF-8') : strtoupper($home_logo);
        if ($away_logo && strpos($away_logo, 'http') !== 0) $away_logo = function_exists('mb_strtoupper') ? mb_strtoupper($away_logo, 'UTF-8') : strtoupper($away_logo);
        $nama_final = $PREFIX_BARU . $nama_bersih_cap;
        if (strpos($atribut, 'group-title=') !== false) {
            $atribut = preg_replace('/group-title="[^"]*"/', 'group-title="' . $NAMA_KATEGORI . '"', $atribut);
        } else {
            $atribut = str_replace('#EXTINF:-1', '#EXTINF:-1 group-title="' . $NAMA_KATEGORI . '"', $atribut);
        }
        $logo_lama = "";
        if (preg_match('/tvg-logo="([^"]*)"/', $atribut, $m)) $logo_lama = html_entity_decode($m[1], ENT_QUOTES, 'UTF-8');
        $logo_group_ini = logo_dari_group($group_asli);
        if ($logo_group_ini) { $logo_baru = $logo_group_ini; $logo_group++; }
        else { $logo_baru = alihin_logo($logo_lama, $home_logo, $away_logo); if ($logo_baru === $LOGO_DEFAULT) $logo_default++; else $logo_vs++; }
        if (count($contoh) < 10) $contoh[] = "$nama_final | group asli: $group_asli -> output: $NAMA_KATEGORI | logo=" . substr($logo_baru, 0, 100);
        if (strpos($atribut, 'tvg-logo=') !== false) $atribut = preg_replace('/tvg-logo="[^"]*"/', 'tvg-logo="' . $logo_baru . '"', $atribut);
        else $atribut = str_replace('#EXTINF:-1', '#EXTINF:-1 tvg-logo="' . $logo_baru . '"', $atribut);
        if (strpos($atribut, 'tvg-name=') !== false) $atribut = preg_replace('/tvg-name="[^"]*"/', 'tvg-name="' . $nama_bersih_cap . '"', $atribut);
        $new_lines[] = $atribut . ',' . $nama_final;
        foreach ($extra_lines as $ul) $new_lines[] = $ul;
        if ($url) { $new_lines[] = $url; $kept++; }
        $i = $j;
    } else $i++;
}

$isi_final = implode("\n", $new_lines) . "\n";
if (!is_dir(dirname($OUTPUT_FILE))) mkdir(dirname($OUTPUT_FILE), 0755, true);
$hasil = file_put_contents($OUTPUT_FILE, $isi_final);
if ($hasil === false) echo "\n❌ GAGAL SIMPAN!\n";
else { echo "\n✅ BERHASIL SIMPAN! $hasil byte ke $OUTPUT_FILE\n"; }
echo "Selesai! Kept (Live): $kept | Dibuang: $buang (UPCOMING: $buang_upcoming) | Logo Group: $logo_group | Logo VS: $logo_vs | Logo Default: $logo_default\n";
foreach ($contoh as $c) echo $c . "\n";
echo "Sukses Boz\n";
?>
