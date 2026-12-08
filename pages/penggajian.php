<?php
$page_title = 'Rekap Jam Kerja & Konversi Gaji Bulanan';
require_once __DIR__ . '/../includes/header.php';
// PROTEKSI KETAT: GURU & WALI KELAS TIDAK BISA MELIHAT GAJI!
require_roles(['admin', 'kepsek', 'bendahara']);

$bulan = $_GET['bulan'] ?? date('Y-m');
[$yr, $mo] = explode('-', $bulan . '-01');

// Ambil semua GTK aktif
$gtks = $pdo->query("SELECT * FROM users WHERE role != 'ortu' AND is_aktif = 1 ORDER BY FIELD(role,'kepsek','admin','bendahara','walikelas','guru'), nama_lengkap ASC")->fetchAll();

// Hitung rekap bulanan dari presensi_gtk
$stP = $pdo->prepare("SELECT * FROM presensi_gtk WHERE DATE_FORMAT(tanggal,'%Y-%m') = ?");
$stP->execute(["{$yr}-{$mo}"]);
$pres_by_user = [];
foreach ($stP->fetchAll() as $p) {
    $pres_by_user[$p['user_id']][] = $p;
}

$rekap = [];
$grand_total = 0;

foreach ($gtks as $g) {
    $plist = $pres_by_user[$g['id']] ?? [];
    $hadir = 0; $terlambat = 0; $izin = 0; $sakit = 0; $alpha = 0; $total_menit = 0;
    foreach ($plist as $p) {
        if ($p['status'] === 'Hadir') $hadir++;
        elseif ($p['status'] === 'Terlambat') { $hadir++; $terlambat++; }
        elseif ($p['status'] === 'Izin') $izin++;
        elseif ($p['status'] === 'Sakit') $sakit++;
        elseif ($p['status'] === 'Alpha') $alpha++;
        if ($p['jam_datang'] && $p['jam_pulang']) {
            $sec = max(0, strtotime($p['jam_pulang']) - strtotime($p['jam_datang']));
            $total_menit += (int)round($sec / 60);
        }
    }
    $total_jam = round($total_menit / 60, 2);
    $uang_hadir = $hadir * (float)$g['tarif_harian'];
    $uang_jam = round($total_jam * (float)$g['tarif_per_jam']);
    $potongan = ($terlambat * (float)$g['potongan_terlambat']) + ($alpha * (float)$g['potongan_alpha']);
    $gaji_bersih = max(0, (float)$g['gaji_pokok'] + $uang_hadir + $uang_jam + (float)$g['tunjangan'] - $potongan);
    $grand_total += $gaji_bersih;

    $rekap[] = [
        'user' => $g,
        'hadir' => $hadir, 'terlambat' => $terlambat, 'izin' => $izin, 'sakit' => $sakit, 'alpha' => $alpha,
        'total_jam' => $total_jam,
        'uang_hadir' => $uang_hadir, 'uang_jam' => $uang_jam, 'potongan' => $potongan,
        'gaji_bersih' => $gaji_bersih
    ];
}
?>
<div class="theme-banner no-print">
  <div>
    <h2><i class="fa-solid fa-money-check-dollar"></i> Konversi Presensi Bulanan ke Penggajian GTK</h2>
    <p>Halaman rahasia khusus <strong>Kepala Sekolah, Bendahara &amp; Admin Utama</strong> (tidak dapat diakses dari akun Guru).</p>
  </div>
  <button class="btn" style="background:#fff;color:var(--primary);" onclick="window.print()"><i class="fa-solid fa-print"></i> Cetak Rekap Gaji PDF</button>
</div>

<div class="kop-surat" style="display:none;" id="kopGaji">
  <img src="../<?= h($cfg['logo']) ?>" alt="Logo">
  <div class="kop-text">
    <h1><?= h($cfg['nama_sekolah']) ?></h1>
    <p><?= h($cfg['alamat']) ?> | NPSN: <?= h($cfg['npsn']) ?></p>
    <p><strong>REKAPITULASI GAJI &amp; KONVERSI KEHADIRAN GTK &mdash; <?= strtoupper(bulan_indo((int)$mo)) ?> <?= h($yr) ?></strong></p>
  </div>
</div>
<style>@media print { #kopGaji { display: flex !important; } }</style>

<div class="card no-print">
  <form method="GET" style="display:flex;gap:12px;align-items:flex-end;flex-wrap:wrap;">
    <div class="form-group" style="margin:0;">
      <label>Pilih Bulan Penggajian</label>
      <input type="month" name="bulan" value="<?= h($bulan) ?>" onchange="this.form.submit()">
    </div>
    <button class="btn btn-primary"><i class="fa-solid fa-calculator"></i> Hitung Gaji Bulan Ini</button>
    <a href="users_gtk.php" class="btn btn-outline"><i class="fa-solid fa-sliders"></i> Atur Tarif Gaji &amp; Jam Kerja GTK</a>
    <div style="margin-left:auto;font-size:16px;font-weight:900;color:#059669;">
      Total Anggaran Gaji: <?= format_rp($grand_total, (int)$cfg['prefix_rp']) ?>
    </div>
  </form>
</div>

<div class="card">
  <h3 class="card-title">Rincian Konversi Kehadiran &amp; Jam Kerja &mdash; <?= bulan_indo((int)$mo) ?> <?= h($yr) ?></h3>
  <div class="table-wrap">
    <table>
      <thead>
        <tr>
          <th>Nama GTK &amp; Jadwal</th>
          <th>Hadir / Jam</th>
          <th>I / S / T / A</th>
          <th>Gaji Pokok</th>
          <th>Uang Hadir + Jam</th>
          <th>Tunjangan</th>
          <th>Potongan</th>
          <th>Total Diterima</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($rekap as $rk): $u = $rk['user']; ?>
        <tr>
          <td>
            <strong><?= h($u['nama_lengkap']) ?></strong><br>
            <span class="badge <?= $u['tipe_kerja']==='fulltime'?'badge-green':'badge-yellow' ?>"><?= strtoupper($u['tipe_kerja']) ?></span>
            <small style="color:var(--muted);"><?= h(hari_kerja_label($u['hari_kerja'])) ?></small>
          </td>
          <td><strong><?= $rk['hadir'] ?> hari</strong><br><small><?= $rk['total_jam'] ?> jam kerja</small></td>
          <td><small>I:<?= $rk['izin'] ?> | S:<?= $rk['sakit'] ?> | T:<?= $rk['terlambat'] ?> | A:<?= $rk['alpha'] ?></small></td>
          <td><?= format_rp($u['gaji_pokok'], (int)$cfg['prefix_rp']) ?></td>
          <td><?= format_rp($rk['uang_hadir'] + $rk['uang_jam'], (int)$cfg['prefix_rp']) ?></td>
          <td><?= format_rp($u['tunjangan'], (int)$cfg['prefix_rp']) ?></td>
          <td style="color:#DC2626;">- <?= format_rp($rk['potongan'], (int)$cfg['prefix_rp']) ?></td>
          <td><strong style="font-size:15px;color:#059669;"><?= format_rp($rk['gaji_bersih'], (int)$cfg['prefix_rp']) ?></strong></td>
        </tr>
        <?php endforeach; ?>
        <tr style="background:#F8FAFC;font-weight:900;">
          <td colspan="7" style="text-align:right;">TOTAL KESELURUHAN GAJI BULAN <?= strtoupper(bulan_indo((int)$mo)) ?> <?= h($yr) ?></td>
          <td style="font-size:16px;color:#065F46;"><?= format_rp($grand_total, (int)$cfg['prefix_rp']) ?></td>
        </tr>
      </tbody>
    </table>
  </div>
  <div style="margin-top:12px;font-size:12.5px;color:var(--muted);">
    <strong>Rumus Konversi:</strong> Total Gaji = Gaji Pokok + (Jumlah Hadir &times; Uang Hadir) + (Total Jam Kerja &times; Tarif/Jam) + Tunjangan &minus; (Terlambat &times; Potongan Terlambat + Alpha &times; Potongan Alpha).
  </div>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
