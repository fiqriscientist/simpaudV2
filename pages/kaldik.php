<?php
$page_title = 'Kalender Pendidikan (2025–2050)';
require_once __DIR__ . '/../includes/header.php';
require_roles(['admin', 'kepsek', 'walikelas', 'guru']);

$ta_list = $pdo->query("SELECT * FROM tahun_ajaran ORDER BY tahun_mulai ASC")->fetchAll();
$ta_id = (int)($_GET['ta_id'] ?? $ta_aktif['id']);
$selected_ta = $ta_aktif;
foreach ($ta_list as $t) { if ((int)$t['id'] === $ta_id) $selected_ta = $t; }

if ($_SERVER['REQUEST_METHOD'] === 'POST' && has_role(['admin', 'kepsek'])) {
    $act = $_POST['act'] ?? '';
    if ($act === 'simpan') {
        $t_mulai = $_POST['tanggal_mulai'];
        $t_selesai = $_POST['tanggal_selesai'] ?: $t_mulai;
        if ($t_selesai < $t_mulai) $t_selesai = $t_mulai;
        $kat = $_POST['kategori'];
        $warna = trim($_POST['warna']) ?: ($kat === 'libur' ? '#EF4444' : ($kat === 'masuk' ? '#10B981' : '#F59E0B'));
        $pdo->prepare("INSERT INTO kaldik (tahun_ajaran_id, tanggal_mulai, tanggal_selesai, judul, kategori, warna, keterangan) VALUES (?,?,?,?,?,?,?)")
            ->execute([(int)$_POST['tahun_ajaran_id'], $t_mulai, $t_selesai, trim($_POST['judul']), $kat, $warna, trim($_POST['keterangan'])]);
        flash_set('success', 'Kegiatan Kaldik berhasil ditambahkan!');
    } elseif ($act === 'hapus') {
        $pdo->prepare("DELETE FROM kaldik WHERE id = ?")->execute([(int)$_POST['id']]);
        flash_set('success', 'Kegiatan Kaldik dihapus.');
    }
    header('Location: kaldik.php?ta_id=' . (int)$_POST['tahun_ajaran_id']);
    exit;
}

$st = $pdo->prepare("SELECT * FROM kaldik WHERE tahun_ajaran_id = ? ORDER BY tanggal_mulai ASC");
$st->execute([$ta_id]);
$events = $st->fetchAll();
?>
<div class="theme-banner">
  <div>
    <h2><i class="fa-solid fa-calendar-check"></i> Kalender Pendidikan (Kaldik 2025–2050)</h2>
    <p>Atur agenda tahunan PAUD dari Juli sampai Juni (tersedia hingga tahun 2050) &amp; cetak rapi via PDF.</p>
  </div>
  <a href="cetak_kaldik.php?ta_id=<?= $ta_id ?>" target="_blank" class="btn" style="background:#fff;color:var(--primary);">
    <i class="fa-solid fa-file-pdf"></i> Cetak Kaldik 1 Tahun (Juli–Juni) PDF
  </a>
</div>

<div class="card">
  <form method="GET" style="display:flex;gap:12px;align-items:center;flex-wrap:wrap;">
    <label style="font-weight:800;">Pilih Tahun Pelajaran (2025–2050):</label>
    <select name="ta_id" onchange="this.form.submit()" style="max-width:260px;">
      <?php foreach ($ta_list as $t): ?>
        <option value="<?= $t['id'] ?>" <?= (int)$t['id'] === $ta_id ? 'selected' : '' ?>>TA <?= h($t['nama']) ?><?= $t['is_aktif'] ? ' (Aktif)' : '' ?></option>
      <?php endforeach; ?>
    </select>
    <a href="cetak_kaldik.php?ta_id=<?= $ta_id ?>" target="_blank" class="btn btn-success btn-sm"><i class="fa-solid fa-print"></i> Pratinjau &amp; Cetak PDF (Juli <?= $selected_ta['tahun_mulai'] ?> – Juni <?= $selected_ta['tahun_selesai'] ?>)</a>
  </form>
</div>

<?php if (has_role(['admin', 'kepsek'])): ?>
<div class="card">
  <h3 class="card-title"><i class="fa-solid fa-plus-circle"></i> Tambah Kegiatan Kaldik TA <?= h($selected_ta['nama']) ?></h3>
  <form method="POST">
    <input type="hidden" name="act" value="simpan">
    <input type="hidden" name="tahun_ajaran_id" value="<?= $ta_id ?>">
    <div class="grid grid-3">
      <div class="form-group"><label>Nama Kegiatan / Hari Libur *</label><input type="text" name="judul" required placeholder="Misal: Outing Class / Libur Idul Fitri"></div>
      <div class="form-group"><label>Tanggal Mulai *</label><input type="date" name="tanggal_mulai" required value="<?= $selected_ta['tahun_mulai'] ?>-07-15"></div>
      <div class="form-group"><label>Tanggal Selesai</label><input type="date" name="tanggal_selesai" value="<?= $selected_ta['tahun_mulai'] ?>-07-15"></div>
      <div class="form-group">
        <label>Status Sekolah</label>
        <select name="kategori">
          <option value="masuk">Sekolah Masuk (Efektif)</option>
          <option value="kegiatan">Sekolah Masuk (Kegiatan Khusus)</option>
          <option value="libur">Sekolah Libur</option>
        </select>
      </div>
      <div class="form-group">
        <label>Warna Penanda di Kalender</label>
        <input type="color" name="warna" value="#2563EB" style="height:44px;padding:3px;">
      </div>
      <div class="form-group"><label>Keterangan Singkat</label><input type="text" name="keterangan" placeholder="Opsional..."></div>
    </div>
    <button type="submit" class="btn btn-primary"><i class="fa-solid fa-floppy-disk"></i> Simpan Kegiatan Kaldik</button>
  </form>
</div>
<?php endif; ?>

<div class="card">
  <h3 class="card-title">Daftar Kegiatan Kaldik TA <?= h($selected_ta['nama']) ?></h3>
  <div class="table-wrap">
    <table>
      <thead><tr><th>No</th><th>Kegiatan Kaldik</th><th>Tanggal</th><th>Status</th><th>Keterangan</th><?= has_role(['admin','kepsek']) ? '<th>Aksi</th>' : '' ?></tr></thead>
      <tbody>
        <?php if (!$events): ?>
          <tr><td colspan="6" style="text-align:center;color:var(--muted);">Belum ada kegiatan Kaldik untuk tahun pelajaran <?= h($selected_ta['nama']) ?>.</td></tr>
        <?php else: foreach ($events as $i => $ev): ?>
        <tr>
          <td><?= $i+1 ?></td>
          <td>
            <span style="display:inline-block;padding:5px 12px;border-radius:999px;background:<?= h($ev['warna']) ?>;color:#fff;font-weight:800;font-size:12.5px;">
              <?= h($ev['judul']) ?>
            </span>
          </td>
          <td><strong><?= tanggal_indo($ev['tanggal_mulai']) ?></strong><?= $ev['tanggal_selesai'] !== $ev['tanggal_mulai'] ? ' s/d ' . tanggal_indo($ev['tanggal_selesai']) : '' ?></td>
          <td>
            <?php if ($ev['kategori']==='libur'): ?>
              <span style="color:#DC2626;font-weight:800;">● Sekolah Libur</span>
            <?php elseif ($ev['kategori']==='masuk'): ?>
              <span style="color:#059669;font-weight:800;">● Sekolah Masuk</span>
            <?php else: ?>
              <span style="color:#D97706;font-weight:800;">● Kegiatan Sekolah</span>
            <?php endif; ?>
          </td>
          <td><?= h($ev['keterangan'] ?: '-') ?></td>
          <?php if (has_role(['admin','kepsek'])): ?>
          <td>
            <form method="POST" onsubmit="return confirm('Hapus kegiatan ini?')">
              <input type="hidden" name="act" value="hapus">
              <input type="hidden" name="tahun_ajaran_id" value="<?= $ta_id ?>">
              <input type="hidden" name="id" value="<?= $ev['id'] ?>">
              <button class="btn btn-danger btn-sm"><i class="fa-solid fa-trash"></i></button>
            </form>
          </td>
          <?php endif; ?>
        </tr>
        <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
