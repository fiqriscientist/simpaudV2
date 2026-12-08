<?php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../config/auth.php';

$cfg = get_pengaturan($pdo);
$kode = $_GET['kode'] ?? '';
if ($kode !== $cfg['kode_signage']) {
    http_response_code(403);
    echo json_encode(['ok' => false, 'msg' => 'Kode signage tidak valid']);
    exit;
}

$today = date('Y-m-d');
$total_siswa = (int)$pdo->query("SELECT COUNT(*) FROM siswa WHERE status='aktif'")->fetchColumn();
$ps = ['H'=>0,'I'=>0,'S'=>0,'A'=>0,'T'=>0,'P'=>0];
$st = $pdo->prepare("SELECT status, COUNT(*) cnt FROM presensi_siswa WHERE tanggal=? GROUP BY status");
$st->execute([$today]);
foreach ($st->fetchAll() as $r) $ps[$r['status']] = (int)$r['cnt'];

$tidak_hadir = $pdo->prepare("SELECT s.nama_siswa, k.nama_kelas, p.status, p.keterangan
    FROM presensi_siswa p JOIN siswa s ON s.id=p.siswa_id LEFT JOIN kelas k ON k.id=s.kelas_id
    WHERE p.tanggal=? AND p.status IN ('I','S','A') ORDER BY s.nama_siswa ASC LIMIT 10");
$tidak_hadir->execute([$today]);

$gtk_hadir = $pdo->prepare("SELECT u.nama_lengkap, p.jam_datang, p.jam_pulang, p.status
    FROM presensi_gtk p JOIN users u ON u.id=p.user_id WHERE p.tanggal=? ORDER BY p.jam_datang ASC LIMIT 12");
$gtk_hadir->execute([$today]);

$qrs = [];
foreach ($pdo->query("SELECT tipe, token FROM qr_tokens")->fetchAll() as $q) $qrs[$q['tipe']] = $q['token'];

echo json_encode([
    'ok' => true,
    'total_siswa' => $total_siswa,
    'presensi_siswa' => $ps,
    'tidak_hadir' => $tidak_hadir->fetchAll(),
    'gtk_hadir' => $gtk_hadir->fetchAll(),
    'qr_datang' => $qrs['datang'] ?? '',
    'qr_pulang' => $qrs['pulang'] ?? '',
    'youtube_video_id' => $cfg['youtube_video_id'],
    'zoom' => (int)$cfg['signage_zoom'],
    'running_text' => $cfg['signage_running_text'],
]);
