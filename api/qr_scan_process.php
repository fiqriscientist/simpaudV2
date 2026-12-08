<?php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../config/auth.php';

if (!is_logged_in() || has_role('ortu')) {
    http_response_code(403);
    echo json_encode(['ok' => false, 'msg' => 'Akses ditolak. Khusus akun GTK / Staf Sekolah.']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true) ?: $_POST;
$token = trim($input['token'] ?? '');
$lat = isset($input['lat']) && $input['lat'] !== '' ? (float)$input['lat'] : null;
$lng = isset($input['lng']) && $input['lng'] !== '' ? (float)$input['lng'] : null;
$demo_mode = !empty($input['demo_mode']);

if ($token === '') {
    echo json_encode(['ok' => false, 'msg' => 'Kode QR kosong atau tidak terbaca.']);
    exit;
}

$cfg = get_pengaturan($pdo);
$user_id = (int)$_SESSION['user']['id'];

// Cek token QR di database
$st = $pdo->prepare("SELECT * FROM qr_tokens WHERE token = ? LIMIT 1");
$st->execute([$token]);
$qr = $st->fetch();
if (!$qr) {
    echo json_encode(['ok' => false, 'msg' => 'Kode QR tidak valid atau sudah kadaluarsa. Pastikan scan QR terbaru di layar sekolah/Signage.']);
    exit;
}

// Validasi lokasi GPS akurat (Haversine)
$is_localhost = in_array($_SERVER['HTTP_HOST'] ?? '', ['localhost', '127.0.0.1'], true) || str_starts_with($_SERVER['HTTP_HOST'] ?? '', 'localhost:');
if ($demo_mode && $is_localhost) {
    $lat = (float)$cfg['latitude'];
    $lng = (float)$cfg['longitude'];
    $jarak = 5;
} else {
    if ($lat === null || $lng === null) {
        echo json_encode(['ok' => false, 'msg' => 'Lokasi GPS belum terdeteksi. Aktifkan GPS HP & izinkan akses lokasi browser.']);
        exit;
    }
    $jarak = haversine_meters((float)$cfg['latitude'], (float)$cfg['longitude'], $lat, $lng);
    $radius = (int)$cfg['radius_meter'];
    if ($jarak > $radius) {
        echo json_encode([
            'ok' => false,
            'msg' => "Di luar jangkauan lokasi sekolah! Jarak Anda {$jarak} meter dari titik sekolah (batas radius maksimal: {$radius} meter)."
        ]);
        exit;
    }
}

$today = date('Y-m-d');
$now = date('H:i:s');

// Ambil jam standar user
$stU = $pdo->prepare("SELECT jam_masuk_standar, jam_pulang_standar FROM users WHERE id = ?");
$stU->execute([$user_id]);
$uInfo = $stU->fetch() ?: ['jam_masuk_standar' => '07:30:00', 'jam_pulang_standar' => '13:30:00'];

$stC = $pdo->prepare("SELECT * FROM presensi_gtk WHERE user_id = ? AND tanggal = ? LIMIT 1");
$stC->execute([$user_id, $today]);
$exist = $stC->fetch();

if ($qr['tipe'] === 'datang') {
    if ($exist && !empty($exist['jam_datang'])) {
        echo json_encode(['ok' => false, 'msg' => 'Anda sudah melakukan presensi DATANG hari ini pada pukul ' . substr($exist['jam_datang'], 0, 5) . ' WIB.']);
        exit;
    }
    $status = ($now > $uInfo['jam_masuk_standar']) ? 'Terlambat' : 'Hadir';
    $ket = "Scan QR Datang (Jarak {$jarak}m)" . ($status === 'Terlambat' ? ' - Melewati jam masuk ' . substr($uInfo['jam_masuk_standar'], 0, 5) : '');
    if ($exist) {
        $pdo->prepare("UPDATE presensi_gtk SET jam_datang=?, status=?, lat_datang=?, lng_datang=?, jarak_meter=?, keterangan=? WHERE id=?")
            ->execute([$now, $status, $lat, $lng, $jarak, $ket, $exist['id']]);
    } else {
        $pdo->prepare("INSERT INTO presensi_gtk (user_id, tanggal, jam_datang, status, lat_datang, lng_datang, jarak_meter, keterangan) VALUES (?,?,?,?,?,?,?,?)")
            ->execute([$user_id, $today, $now, $status, $lat, $lng, $jarak, $ket]);
    }
    echo json_encode(['ok' => true, 'msg' => "Presensi DATANG berhasil dicatat pukul " . substr($now, 0, 5) . " WIB! Status: {$status} (Jarak {$jarak}m)."]);
    exit;
} else {
    // Pulang
    if (!$exist) {
        $pdo->prepare("INSERT INTO presensi_gtk (user_id, tanggal, jam_pulang, status, lat_datang, lng_datang, jarak_meter, keterangan) VALUES (?,?,?,'Hadir',?,?,?,?)")
            ->execute([$user_id, $today, $now, $lat, $lng, $jarak, "Scan QR Pulang (Jarak {$jarak}m)"]);
    } else {
        $ket = trim(($exist['keterangan'] ?? '') . " | Pulang QR pukul " . substr($now, 0, 5));
        $pdo->prepare("UPDATE presensi_gtk SET jam_pulang=?, keterangan=? WHERE id=?")
            ->execute([$now, $ket, $exist['id']]);
    }
    echo json_encode(['ok' => true, 'msg' => "Presensi PULANG berhasil dicatat pukul " . substr($now, 0, 5) . " WIB! Terima kasih atas dedikasi hari ini (Jarak {$jarak}m)."]);
    exit;
}
