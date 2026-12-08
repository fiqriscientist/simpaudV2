<?php
require_once __DIR__ . '/../config/auth.php';
require_roles(['admin', 'kepsek', 'walikelas', 'guru']);
$cfg = get_pengaturan($pdo);
$ta_aktif = get_tahun_aktif($pdo);

$ta_id = (int)($_GET['ta_id'] ?? $ta_aktif['id']);
$stTa = $pdo->prepare("SELECT * FROM tahun_ajaran WHERE id = ?");
$stTa->execute([$ta_id]);
$ta = $stTa->fetch() ?: $ta_aktif;

$stEv = $pdo->prepare("SELECT * FROM kaldik WHERE tahun_ajaran_id = ? ORDER BY tanggal_mulai ASC");
$stEv->execute([$ta['id']]);
$events = $stEv->fetchAll();

// Map setiap tanggal -> warna & judul event
$date_map = [];
foreach ($events as $ev) {
    $c = strtotime($ev['tanggal_mulai']);
    $e = strtotime($ev['tanggal_selesai']);
    while ($c <= $e) {
        $d = date('Y-m-d', $c);
        $date_map[$d] = ['warna' => $ev['warna'], 'judul' => $ev['judul'], 'kategori' => $ev['kategori']];
        $c = strtotime('+1 day', $c);
    }
}

// Susun 12 bulan: Juli (tahun_mulai) s/d Juni (tahun_selesai)
$months = [];
for ($m = 7; $m <= 12; $m++) $months[] = [(int)$ta['tahun_mulai'], $m];
for ($m = 1; $m <= 6; $m++)  $months[] = [(int)$ta['tahun_selesai'], $m];
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>Kalender Pendidikan TA <?= h($ta['nama']) ?> (Juli–Juni)</title>
  <style>
    @page { size: A4 landscape; margin: 8mm; }
    * { box-sizing: border-box; font-family: 'Segoe UI', Arial, sans-serif; }
    body { margin: 0; padding: 14px; color: #1E293B; font-size: 10.5px; }
    .toolbar { margin-bottom: 12px; display: flex; gap: 10px; }
    .btn { padding: 8px 16px; border: none; border-radius: 8px; cursor: pointer; font-weight: 700; text-decoration: none; font-size: 13px; }
    .btn-print { background: <?= h($cfg['warna_primer']) ?>; color: #fff; }
    .btn-back { background: #E2E8F0; color: #1E293B; }
    .kop { display: flex; align-items: center; gap: 12px; border-bottom: 3px double #0F172A; padding-bottom: 6px; margin-bottom: 10px; }
    .kop img { width: 54px; height: 54px; object-fit: contain; }
    .kop-c { flex: 1; text-align: center; }
    .kop-c h1 { margin: 0; font-size: 16px; text-transform: uppercase; }
    .kop-c p { margin: 1px 0 0; font-size: 10.5px; }
    .cal-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 8px; }
    .m-card { border: 1px solid #CBD5E1; border-radius: 8px; overflow: hidden; break-inside: avoid; }
    .m-head { background: <?= h($cfg['warna_primer']) ?>; color: #fff; text-align: center; font-weight: 800; padding: 4px; font-size: 11px; }
    .m-tbl { width: 100%; border-collapse: collapse; table-layout: fixed; }
    .m-tbl th, .m-tbl td { text-align: center; padding: 2px 1px; font-size: 9.5px; border: 1px solid #F1F5F9; }
    .m-tbl th { background: #F8FAFC; font-weight: 800; color: #475569; }
    .sun { color: #DC2626; font-weight: 800; background: #FFF1F2; }
    .ev-day { color: #fff !important; font-weight: 800; border-radius: 4px; }
    .legend-box { margin-top: 10px; border: 1px solid #CBD5E1; border-radius: 8px; padding: 8px 10px; }
    .legend-box h3 { margin: 0 0 6px; font-size: 11.5px; text-transform: uppercase; }
    .legend-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 4px 12px; font-size: 10px; }
    .legend-item { display: flex; align-items: center; gap: 6px; }
    .dot { width: 10px; height: 10px; border-radius: 3px; flex-shrink: 0; }
    .ttd { display: flex; justify-content: flex-end; margin-top: 10px; padding-right: 30px; text-align: center; font-size: 10.5px; }
    @media print {
      body { padding: 0; }
      .toolbar { display: none; }
      * { -webkit-print-color-adjust: exact !important; print-color-adjust: exact !important; }
    }
  </style>
</head>
<body>
  <div class="toolbar">
    <button class="btn btn-print" onclick="window.print()">🖨️ Cetak / Simpan Kaldik 1 Tahun (PDF A4 Landscape)</button>
    <a class="btn btn-back" href="kaldik.php?ta_id=<?= $ta['id'] ?>">&larr; Kembali ke Kaldik</a>
  </div>

  <div class="kop">
    <img src="../<?= h($cfg['logo']) ?>" alt="Logo">
    <div class="kop-c">
      <h1>KALENDER PENDIDIKAN <?= h($cfg['nama_sekolah']) ?></h1>
      <p><strong>TAHUN PELAJARAN <?= h($ta['nama']) ?> (JULI <?= (int)$ta['tahun_mulai'] ?> &ndash; JUNI <?= (int)$ta['tahun_selesai'] ?>)</strong></p>
      <p><?= h($cfg['alamat']) ?> | NPSN: <?= h($cfg['npsn']) ?></p>
    </div>
    <div style="width:54px;"></div>
  </div>

  <div class="cal-grid">
    <?php foreach ($months as [$y, $m]):
      $first_ts = strtotime(sprintf('%04d-%02d-01', $y, $m));
      $start_dow = (int)date('w', $first_ts); // 0=Min .. 6=Sab
      $days = (int)date('t', $first_ts);
    ?>
    <div class="m-card">
      <div class="m-head"><?= strtoupper(bulan_indo($m)) ?> <?= $y ?></div>
      <table class="m-tbl">
        <thead><tr><th class="sun">M</th><th>S</th><th>S</th><th>R</th><th>K</th><th>J</th><th>S</th></tr></thead>
        <tbody>
          <tr>
          <?php
            for ($b = 0; $b < $start_dow; $b++) echo '<td></td>';
            $dow = $start_dow;
            for ($d = 1; $d <= $days; $d++) {
                $ymd = sprintf('%04d-%02d-%02d', $y, $m, $d);
                $ev = $date_map[$ymd] ?? null;
                $cls = ($dow === 0) ? 'sun' : '';
                if ($ev) {
                    echo '<td class="ev-day" style="background:' . h($ev['warna']) . ';" title="' . h($ev['judul']) . '">' . $d . '</td>';
                } else {
                    echo '<td class="' . $cls . '">' . $d . '</td>';
                }
                $dow++;
                if ($dow === 7 && $d < $days) { echo '</tr><tr>'; $dow = 0; }
            }
            while ($dow > 0 && $dow < 7) { echo '<td></td>'; $dow++; }
          ?>
          </tr>
        </tbody>
      </table>
    </div>
    <?php endforeach; ?>
  </div>

  <div class="legend-box">
    <h3>Daftar Agenda &amp; Keterangan Kaldik TA <?= h($ta['nama']) ?></h3>
    <div class="legend-grid">
      <?php if (!$events): ?>
        <div>Belum ada kegiatan yang dimasukkan.</div>
      <?php else: foreach ($events as $ev): ?>
        <div class="legend-item">
          <span class="dot" style="background:<?= h($ev['warna']) ?>;"></span>
          <span><strong><?= date('d/m/y', strtotime($ev['tanggal_mulai'])) ?><?= $ev['tanggal_selesai']!==$ev['tanggal_mulai']?'-'.date('d/m/y', strtotime($ev['tanggal_selesai'])):'' ?>:</strong> <?= h($ev['judul']) ?></span>
        </div>
      <?php endforeach; endif; ?>
    </div>
  </div>

  <div class="ttd">
    <div>
      Mengetahui, Kepala Sekolah<br><br><br>
      <strong><u><?= h($cfg['nama_kepsek']) ?></u></strong><br>
      NIP/NIY. <?= h($cfg['nip_kepsek']) ?>
    </div>
  </div>
</body>
</html>
