<?php
require_once __DIR__ . '/../config/auth.php';
require_roles(['admin', 'kepsek', 'walikelas', 'guru']);
$cfg = get_pengaturan($pdo);
$ta_aktif = get_tahun_aktif($pdo);

$kelas_id = (int)($_GET['kelas_id'] ?? 0);
$bulan = $_GET['bulan'] ?? date('Y-m');
[$yr, $mo] = explode('-', $bulan . '-01');
$days_in_month = (int)date('t', strtotime("{$yr}-{$mo}-01"));

$stK = $pdo->prepare("SELECT k.*, u.nama_lengkap AS wali FROM kelas k LEFT JOIN users u ON u.id = k.wali_kelas_id WHERE k.id = ?");
$stK->execute([$kelas_id]);
$kelas = $stK->fetch() ?: ['nama_kelas' => 'Semua Kelas', 'wali' => '-'];

$sqlS = "SELECT * FROM siswa WHERE status='aktif'" . ($kelas_id > 0 ? " AND kelas_id = ?" : "") . " ORDER BY nama_siswa ASC";
$stS = $pdo->prepare($sqlS);
$stS->execute($kelas_id > 0 ? [$kelas_id] : []);
$siswa_list = $stS->fetchAll();

// Map presensi [siswa_id][day] => status
$stP = $pdo->prepare("SELECT siswa_id, DAY(tanggal) AS tgl, status FROM presensi_siswa WHERE DATE_FORMAT(tanggal,'%Y-%m') = ?");
$stP->execute(["{$yr}-{$mo}"]);
$pmap = [];
foreach ($stP->fetchAll() as $p) {
    $pmap[$p['siswa_id']][(int)$p['tgl']] = $p['status'];
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>Cetak Rekap Presensi Siswa - <?= h($kelas['nama_kelas']) ?> (<?= h($bulan) ?>)</title>
  <style>
    @page { size: A4 landscape; margin: 10mm; }
    * { box-sizing: border-box; font-family: 'Segoe UI', Arial, sans-serif; }
    body { margin: 0; padding: 16px; color: #111; font-size: 11px; }
    .toolbar { margin-bottom: 14px; display: flex; gap: 10px; }
    .btn { padding: 8px 16px; border: none; border-radius: 8px; cursor: pointer; font-weight: 700; text-decoration: none; font-size: 13px; }
    .btn-print { background: <?= h($cfg['warna_primer']) ?>; color: #fff; }
    .btn-back { background: #E2E8F0; color: #1E293B; }
    .kop { display: flex; align-items: center; gap: 14px; border-bottom: 4px double #000; padding-bottom: 8px; margin-bottom: 12px; }
    .kop img { width: 66px; height: 66px; object-fit: contain; }
    .kop-center { flex: 1; text-align: center; }
    .kop-center h1 { margin: 0; font-size: 18px; text-transform: uppercase; letter-spacing: 0.6px; }
    .kop-center p { margin: 2px 0 0; font-size: 11.5px; }
    .doc-title { text-align: center; margin-bottom: 10px; }
    .doc-title h2 { margin: 0; font-size: 14px; text-transform: uppercase; }
    .doc-meta { display: flex; justify-content: space-between; margin-bottom: 8px; font-weight: 700; font-size: 11.5px; }
    table { width: 100%; border-collapse: collapse; table-layout: fixed; }
    th, td { border: 1px solid #334155; text-align: center; padding: 3px 2px; font-size: 10px; }
    th { background: #F1F5F9; font-weight: 800; }
    td.nama { text-align: left; padding-left: 5px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .st-H { color: #059669; font-weight: 800; }
    .st-I { background: #FEF3C7; color: #92400E; font-weight: 800; }
    .st-S { background: #DBEAFE; color: #1E40AF; font-weight: 800; }
    .st-A { background: #FEE2E2; color: #991B1B; font-weight: 800; }
    .st-T { background: #F3E8FF; color: #6B21A8; font-weight: 800; }
    .st-P { background: #E2E8F0; color: #334155; font-weight: 800; }
    .sun { background: #FFF1F2 !important; }
    .ttd-wrap { display: flex; justify-content: space-between; margin-top: 22px; padding: 0 36px; font-size: 11.5px; }
    .ttd-box { text-align: center; width: 220px; }
    @media print {
      body { padding: 0; }
      .toolbar { display: none; }
      * { -webkit-print-color-adjust: exact !important; print-color-adjust: exact !important; }
    }
  </style>
</head>
<body>
  <div class="toolbar">
    <button class="btn btn-print" onclick="window.print()">🖨️ Cetak / Simpan sebagai PDF (A4 Landscape)</button>
    <a class="btn btn-back" href="presensi_siswa.php?kelas_id=<?= $kelas_id ?>&bulan=<?= urlencode($bulan) ?>">&larr; Kembali</a>
  </div>

  <!-- KOP SURAT -->
  <div class="kop">
    <img src="../<?= h($cfg['logo']) ?>" alt="Logo">
    <div class="kop-center">
      <h1><?= h($cfg['nama_sekolah']) ?></h1>
      <p><?= h($cfg['alamat']) ?></p>
      <p>NPSN: <?= h($cfg['npsn']) ?> &nbsp;|&nbsp; Email: <?= h($cfg['email']) ?> &nbsp;|&nbsp; Telp/WA: <?= h($cfg['no_wa']) ?></p>
    </div>
    <div style="width:66px;"></div>
  </div>

  <div class="doc-title">
    <h2>REKAPITULASI PRESENSI KEHADIRAN SISWA BULANAN</h2>
  </div>

  <div class="doc-meta">
    <div>Kelas / Rombel: <?= h($kelas['nama_kelas']) ?> &nbsp;|&nbsp; Wali Kelas: <?= h($kelas['wali'] ?: '-') ?></div>
    <div>Bulan: <?= bulan_indo((int)$mo) ?> <?= h($yr) ?> &nbsp;|&nbsp; TA: <?= h($ta_aktif['nama']) ?> (<?= h($ta_aktif['semester']) ?>)</div>
  </div>

  <table>
    <thead>
      <tr>
        <th rowspan="2" style="width:24px;">No</th>
        <th rowspan="2" style="width:140px;">Nama Siswa</th>
        <th colspan="<?= $days_in_month ?>">Tanggal (<?= bulan_indo((int)$mo) ?> <?= h($yr) ?>)</th>
        <th colspan="6" style="width:132px;">Jumlah</th>
        <th rowspan="2" style="width:36px;">%</th>
      </tr>
      <tr>
        <?php for ($d = 1; $d <= $days_in_month; $d++):
          $is_sun = (date('w', strtotime("{$yr}-{$mo}-" . sprintf('%02d', $d))) == 0);
        ?>
          <th class="<?= $is_sun ? 'sun' : '' ?>"><?= $d ?></th>
        <?php endfor; ?>
        <th>H</th><th>T</th><th>I</th><th>S</th><th>A</th><th>P</th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($siswa_list as $idx => $s):
        $cnt = ['H'=>0,'T'=>0,'I'=>0,'S'=>0,'A'=>0,'P'=>0];
      ?>
      <tr>
        <td><?= $idx + 1 ?></td>
        <td class="nama"><?= h($s['nama_siswa']) ?></td>
        <?php for ($d = 1; $d <= $days_in_month; $d++):
          $is_sun = (date('w', strtotime("{$yr}-{$mo}-" . sprintf('%02d', $d))) == 0);
          $st = $pmap[$s['id']][$d] ?? '';
          if ($st && isset($cnt[$st])) $cnt[$st]++;
        ?>
          <td class="<?= $is_sun ? 'sun' : '' ?> <?= $st ? 'st-' . $st : '' ?>"><?= h($st) ?></td>
        <?php endfor; ?>
        <td><strong><?= $cnt['H'] ?></strong></td>
        <td><?= $cnt['T'] ?></td>
        <td><?= $cnt['I'] ?></td>
        <td><?= $cnt['S'] ?></td>
        <td><?= $cnt['A'] ?></td>
        <td><?= $cnt['P'] ?></td>
        <?php $tot = array_sum($cnt); $pct = $tot > 0 ? round(($cnt['H']+$cnt['T'])/$tot*100) : 0; ?>
        <td><strong><?= $pct ?>%</strong></td>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table>

  <div style="margin-top:8px;font-size:10px;">
    <strong>Keterangan:</strong> H = Hadir, T = Terlambat, I = Izin, S = Sakit, A = Alpha, P = Pulang Mendahului.
  </div>

  <div class="ttd-wrap">
    <div class="ttd-box">
      Mengetahui,<br>Kepala Sekolah<br><br><br><br>
      <strong><u><?= h($cfg['nama_kepsek']) ?></u></strong><br>
      NIP/NIY. <?= h($cfg['nip_kepsek']) ?>
    </div>
    <div class="ttd-box">
      <?= h(tanggal_indo(date('Y-m-d'))) ?><br>Wali Kelas <?= h($kelas['nama_kelas']) ?><br><br><br><br>
      <strong><u><?= h($kelas['wali'] ?: '...................................') ?></u></strong>
    </div>
  </div>
</body>
</html>
