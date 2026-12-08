<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/db.php';

function get_pengaturan(PDO $pdo): array {
    static $cache = null;
    if ($cache === null) {
        $stmt = $pdo->query("SELECT * FROM pengaturan WHERE id = 1 LIMIT 1");
        $cache = $stmt->fetch() ?: [
            'nama_sekolah' => 'KB & TK PAUD CERIA',
            'npsn' => '-',
            'alamat' => '-',
            'email' => '-',
            'no_wa' => '-',
            'nama_operator' => 'Operator',
            'nama_kepsek' => 'Kepala Sekolah',
            'logo' => 'assets/img/logo_default.svg',
            'login_bg' => 'assets/img/paud_hero.svg',
            'warna_primer' => '#E11D48',
            'warna_sekunder' => '#881337',
            'latitude' => -7.9535387,
            'longitude' => 112.6390282,
            'radius_meter' => 100,
            'alias_siswa' => 'Siswa',
            'alias_gtk' => 'GTK',
            'prefix_rp' => 1,
            'kode_signage' => 'PAUD2026TV',
            'youtube_video_id' => 'jfKfPfyJRdk',
            'signage_zoom' => 100,
            'signage_running_text' => 'Selamat Datang di PAUD Ceria!',
        ];
    }
    return $cache;
}

function get_tahun_aktif(PDO $pdo): array {
    static $ta = null;
    if ($ta === null) {
        $stmt = $pdo->query("SELECT * FROM tahun_ajaran WHERE is_aktif = 1 LIMIT 1");
        $ta = $stmt->fetch();
        if (!$ta) {
            $ta = $pdo->query("SELECT * FROM tahun_ajaran ORDER BY tahun_mulai ASC LIMIT 1")->fetch();
        }
    }
    return $ta ?: ['id' => 1, 'nama' => '2026/2027', 'tahun_mulai' => 2026, 'tahun_selesai' => 2027, 'semester' => 'Ganjil'];
}

function current_user(): ?array {
    return $_SESSION['user'] ?? null;
}

function is_logged_in(): bool {
    return isset($_SESSION['user']['id']);
}

function require_login(): void {
    if (!is_logged_in()) {
        header('Location: ../login.php');
        exit;
    }
}

function has_role($roles): bool {
    if (!is_logged_in()) return false;
    $roles = is_array($roles) ? $roles : [$roles];
    return in_array($_SESSION['user']['role'], $roles, true);
}

function require_roles(array $allowed_roles): void {
    require_login();
    if (!has_role($allowed_roles)) {
        http_response_code(403);
        echo '<div style="font-family:sans-serif;max-width:520px;margin:60px auto;padding:28px;border-radius:16px;background:#fff1f2;border:1px solid #fda4af;text-align:center;">
            <h2 style="color:#be123c;margin-top:0;">Akses Dibatasi</h2>
            <p style="color:#475569;">Maaf, peran akun Anda (<strong>' . htmlspecialchars(role_label($_SESSION['user']['role'])) . '</strong>) tidak memiliki izin untuk membuka halaman ini.</p>
            <a href="dashboard.php" style="display:inline-block;margin-top:12px;padding:10px 20px;background:#be123c;color:#fff;text-decoration:none;border-radius:10px;">Kembali ke Dashboard</a>
        </div>';
        exit;
    }
}

function role_label(string $role): string {
    $map = [
        'admin' => 'Admin / Operator Sekolah',
        'kepsek' => 'Kepala Sekolah',
        'bendahara' => 'Bendahara',
        'walikelas' => 'Wali Kelas',
        'guru' => 'Guru / GTK',
        'ortu' => 'Orang Tua / Wali',
    ];
    return $map[$role] ?? ucfirst($role);
}

function predikat_label(string $p): string {
    $map = [
        'BSB' => 'Berkembang Sangat Baik (BSB)',
        'BSH' => 'Berkembang Sesuai Harapan (BSH)',
        'MB'  => 'Mulai Berkembang (MB)',
        'BB'  => 'Belum Berkembang (BB)',
    ];
    return $map[$p] ?? $p;
}

function predikat_stars(string $p): string {
    $map = [
        'BSB' => '⭐⭐⭐⭐',
        'BSH' => '⭐⭐⭐',
        'MB'  => '⭐⭐',
        'BB'  => '⭐',
    ];
    return $map[$p] ?? '⭐⭐⭐';
}

function h(?string $s): string {
    return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
}

function format_rp($angka, int $prefix = 1): string {
    $val = number_format((float)$angka, 0, ',', '.');
    return $prefix ? 'Rp ' . $val : $val;
}

function tanggal_indo(string $date, bool $with_day = false): string {
    if (!$date || $date === '0000-00-00') return '-';
    $ts = strtotime($date);
    $hari = ['Minggu','Senin','Selasa','Rabu','Kamis','Jumat','Sabtu'];
    $bulan = [1=>'Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
    $str = date('j', $ts) . ' ' . $bulan[(int)date('n', $ts)] . ' ' . date('Y', $ts);
    return $with_day ? $hari[(int)date('w', $ts)] . ', ' . $str : $str;
}

function bulan_indo(int $m): string {
    $bulan = [1=>'Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
    return $bulan[$m] ?? '';
}

function hari_kerja_label(?string $csv): string {
    if (!$csv) return '-';
    $map = [1=>'Sen',2=>'Sel',3=>'Rab',4=>'Kam',5=>'Jum',6=>'Sab',7=>'Min'];
    $parts = array_filter(explode(',', $csv));
    $out = [];
    foreach ($parts as $p) {
        if (isset($map[(int)$p])) $out[] = $map[(int)$p];
    }
    return implode(', ', $out);
}

function haversine_meters(float $lat1, float $lon1, float $lat2, float $lon2): int {
    $R = 6371000;
    $dLat = deg2rad($lat2 - $lat1);
    $dLon = deg2rad($lon2 - $lon1);
    $a = sin($dLat / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLon / 2) ** 2;
    return (int)round($R * 2 * atan2(sqrt($a), sqrt(1 - $a)));
}

function flash_set(string $type, string $msg): void {
    $_SESSION['flash'] = ['type' => $type, 'msg' => $msg];
}

function flash_get(): ?array {
    if (!empty($_SESSION['flash'])) {
        $f = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $f;
    }
    return null;
}

function base_url(string $path = ''): string {
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $script = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME']));
    $root = preg_replace('#/(pages|api)$#', '', rtrim($script, '/'));
    return $scheme . '://' . $host . $root . '/' . ltrim($path, '/');
}
