<?php
$page_title = 'Laporan Presensi GTK';
require_once __DIR__ . '/../includes/header.php';
require_roles(['admin', 'kepsek', 'bendahara', 'walikelas', 'guru']);

$can_see_all = has_role(['admin', 'kepsek', 'bendahara']);
$tgl_awal = $_GET['tgl_awal'] ?? date('Y-m-01');
$tgl_akhir = $_GET['tgl_akhir'] ?? date('Y-m-t');
$filter_uid = $can_see_all ? (int)($_GET['user_id'] ?? 0) : (int)$user['id'];

$gtk_list = $pdo->query("SELECT id, nama_lengkap, tipe_kerja, hari_kerja FROM users WHERE role != 'ortu' ORDER BY nama_lengkap ASC")->fetchAll();

$sql = "SELECT p.*, u.nama_lengkap, u.jabatan, u.tipe_kerja, u.hari_kerja
        FROM presensi_gtk p
        JOIN users u ON u.id = p.user_id
        WHERE p.tanggal BETWEEN ? AND ?";
$params = [$tgl_awal, $tgl_akhir];
if ($filter_uid > 0) {
    $sql .= " AND p.user_id = ?";
    $params[] = $filter_uid;
}
$sql .= " ORDER BY p.tanggal DESC, u.nama_lengkap ASC";
$st = $pdo->prepare($sql);
$st->execute($params);
$rows = $st->fetchAll();
?>
<div class="theme-banner no-print">
  <div>
    <h2><i class="fa-solid fa-chart-column"></i> Laporan Presensi GTK</h2>
    <p>Filter fleksibel per orang, per rentang tanggal kalender, atau seluruh pegawai, siap cetak dengan Kop Surat.</p>
  </div>
  <button class="btn" style="background:#fff;color:var(--primary);" onclick="window.print()"><i class="fa-solid fa-print"></i> Cetak Laporan PDF</button>
</div>

<!-- KOP SURAT KHUSUS CETAK -->
<div class="kop-surat" style="display:none;" id="printKop">
  <img src="../<?= h($cfg['logo']) ?>" alt="Logo">
  <div class="kop-text">
    <h1><?= h($cfg['nama_sekolah']) ?></h1>
    <p><?= h($cfg['alamat']) ?> | NPSN: <?= h($cfg['npsn']) ?></p>
    <p><strong>LAPORAN PRESENSI KEPEGAWAIAN (<?= tanggal_indo($tgl_awal) ?> s/d <?= tanggal_indo($tgl_akhir) ?>)</strong></p>
  </div>
</div>
<style>@media print { #printKop { display: flex !important; } }</style>

<div class="card no-print">
  <form method="GET" style="display:flex;gap:12px;flex-wrap:wrap;align-items:flex-end;">
    <?php if ($can_see_all): ?>
    <div class="form-group" style="margin:0;min-width:220px;">
      <label>Pilih Pegawai / GTK</label>
      <select name="user_id">
        <option value="0">-- Semua GTK / Pegawai --</option>
        <?php foreach ($gtk_list as $g): ?>
          <option value="<?= $g['id'] ?>" <?= $filter_uid == $g['id'] ? 'selected' : '' ?>><?= h($g['nama_lengkap']) ?> (<?= strtoupper($g['tipe_kerja']) ?>)</option>
        <?php endforeach; ?>
      </select>
    </div>
    <?php endif; ?>
    <div class="form-group" style="margin:0;">
      <label>Dari Tanggal</label>
      <input type="date" name="tgl_awal" value="<?= h($tgl_awal) ?>">
    </div>
    <div class="form-group" style="margin:0;">
      <label>Sampai Tanggal</label>
      <input type="date" name="tgl_akhir" value="<?= h($tgl_akhir) ?>">
    </div>
    <button class="btn btn-primary"><i class="fa-solid fa-filter"></i> Tampilkan Laporan</button>
  </form>
</div>

<div class="card">
  <h3 class="card-title">Detail Kehadiran GTK (<?= tanggal_indo($tgl_awal) ?> s/d <?= tanggal_indo($tgl_akhir) ?>)</h3>
  <div class="table-wrap">
    <table>
      <thead>
        <tr><th>Tanggal</th><th>Nama GTK</th><th>Tipe Kerja</th><th>Jam Datang</th><th>Jam Pulang</th><th>Durasi</th><th>Status</th><th>Jarak &amp; Keterangan</th></tr>
      </thead>
      <tbody>
        <?php if (!$rows): ?>
          <tr><td colspan="8" style="text-align:center;color:var(--muted);">Belum ada data presensi GTK pada rentang tanggal ini.</td></tr>
        <?php else: foreach ($rows as $r):
          $durasi = '-';
          if ($r['jam_datang'] && $r['jam_pulang']) {
              $sec = max(0, strtotime($r['jam_pulang']) - strtotime($r['jam_datang']));
              $durasi = floor($sec/3600) . 'j ' . floor(($sec%3600)/60) . 'm';
          }
          $bcls = $r['status']==='Hadir'?'badge-green':($r['status']==='Terlambat'?'badge-purple':($r['status']==='Izin'?'badge-yellow':($r['status']==='Sakit'?'badge-blue':'badge-red')));
        ?>
        <tr>
          <td><?= tanggal_indo($r['tanggal']) ?></td>
          <td><strong><?= h($r['nama_lengkap']) ?></strong><br><small style="color:var(--muted);"><?= h($r['jabatan']) ?></small></td>
          <td><span class="badge <?= $r['tipe_kerja']==='fulltime'?'badge-green':'badge-yellow' ?>"><?= strtoupper($r['tipe_kerja']) ?></span></td>
          <td><strong><?= $r['jam_datang'] ? substr($r['jam_datang'],0,5) : '-' ?></strong></td>
          <td><strong><?= $r['jam_pulang'] ? substr($r['jam_pulang'],0,5) : '-' ?></strong></td>
          <td><?= $durasi ?></td>
          <td><span class="badge <?= $bcls ?>"><?= h($r['status']) ?></span></td>
          <td><small><?= $r['jarak_meter'] !== null ? $r['jarak_meter'].'m &bull; ' : '' ?><?= h($r['keterangan']) ?></small></td>
        </tr>
        <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
