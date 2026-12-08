<?php
$page_title = 'Arsip Dokumen PDF (RKT, RKAT, Jurnal & Kurikulum)';
require_once __DIR__ . '/../includes/header.php';
require_roles(['admin', 'kepsek', 'bendahara', 'walikelas', 'guru']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $act = $_POST['act'] ?? '';
    if ($act === 'upload') {
        if (!empty($_FILES['file_pdf']['name']) && $_FILES['file_pdf']['error'] === UPLOAD_ERR_OK) {
            $ext = strtolower(pathinfo($_FILES['file_pdf']['name'], PATHINFO_EXTENSION));
            if ($ext !== 'pdf') {
                flash_set('danger', 'Hanya file format .PDF yang diizinkan agar bisa langsung dibaca di website!');
            } else {
                $fname = 'doc_' . time() . '_' . preg_replace('/[^a-zA-Z0-9._-]/', '_', basename($_FILES['file_pdf']['name']));
                move_uploaded_file($_FILES['file_pdf']['tmp_name'], __DIR__ . '/../uploads/dokumen/' . $fname);
                $pdo->prepare("INSERT INTO dokumen_pdf (judul, kategori, tahun_ajaran, deskripsi, nama_file, uploaded_by) VALUES (?,?,?,?,?,?)")
                    ->execute([trim($_POST['judul']), $_POST['kategori'], trim($_POST['tahun_ajaran']) ?: $ta_aktif['nama'], trim($_POST['deskripsi']), 'uploads/dokumen/' . $fname, $user['id']]);
                flash_set('success', 'Dokumen PDF berhasil diunggah dan langsung bisa dibaca di aplikasi!');
            }
        }
    } elseif ($act === 'hapus' && has_role(['admin', 'kepsek'])) {
        $id = (int)$_POST['id'];
        $st = $pdo->prepare("SELECT nama_file FROM dokumen_pdf WHERE id = ?");
        $st->execute([$id]);
        $f = $st->fetchColumn();
        if ($f && file_exists(__DIR__ . '/../' . $f)) @unlink(__DIR__ . '/../' . $f);
        $pdo->prepare("DELETE FROM dokumen_pdf WHERE id = ?")->execute([$id]);
        flash_set('success', 'Dokumen PDF berhasil dihapus.');
    }
    header('Location: dokumen_pdf.php');
    exit;
}

$kat_filter = $_GET['kategori'] ?? '';
$sql = "SELECT d.*, u.nama_lengkap AS pengunggah FROM dokumen_pdf d LEFT JOIN users u ON u.id = d.uploaded_by";
$params = [];
if ($kat_filter !== '') { $sql .= " WHERE d.kategori = ?"; $params[] = $kat_filter; }
$sql .= " ORDER BY d.created_at DESC";
$st = $pdo->prepare($sql);
$st->execute($params);
$docs = $st->fetchAll();
?>
<div class="theme-banner">
  <div>
    <h2><i class="fa-solid fa-file-pdf"></i> Arsip Digital RKT, RKAT, Jurnal Mengajar &amp; Kurikulum</h2>
    <p>Upload laporan format PDF tersimpan rapi dan dapat langsung dibaca (Embedded PDF Reader) di dalam website.</p>
  </div>
</div>

<div class="card">
  <h3 class="card-title"><i class="fa-solid fa-cloud-arrow-up"></i> Upload Laporan / Dokumen PDF Baru</h3>
  <form method="POST" enctype="multipart/form-data">
    <input type="hidden" name="act" value="upload">
    <div class="grid grid-3">
      <div class="form-group"><label>Judul Dokumen *</label><input type="text" name="judul" required placeholder="Misal: RKT PAUD 2026/2027 atau Jurnal Mengajar Nov"></div>
      <div class="form-group">
        <label>Kategori Dokumen *</label>
        <select name="kategori" required>
          <option value="RKT">RKT (Rencana Kerja Tahunan)</option>
          <option value="RKAT">RKAT (Rencana Kerja &amp; Anggaran)</option>
          <option value="Jurnal Mengajar">Jurnal Mengajar Guru</option>
          <option value="Dokumen Kurikulum">Dokumen Kurikulum (KOSP/Modul Ajar)</option>
          <option value="Lainnya">Dokumen Lainnya</option>
        </select>
      </div>
      <div class="form-group"><label>Tahun Ajaran</label><input type="text" name="tahun_ajaran" value="<?= h($ta_aktif['nama']) ?>"></div>
    </div>
    <div class="form-grid">
      <div class="form-group"><label>Deskripsi Singkat</label><input type="text" name="deskripsi" placeholder="Catatan ringkas dokumen..."></div>
      <div class="form-group"><label>Pilih File PDF *</label><input type="file" name="file_pdf" accept=".pdf,application/pdf" required></div>
    </div>
    <button type="submit" class="btn btn-primary"><i class="fa-solid fa-upload"></i> Upload Dokumen PDF</button>
  </form>
</div>

<div class="card">
  <div class="card-title">
    <span>Daftar Arsip Dokumen PDF</span>
    <div style="display:flex;gap:6px;flex-wrap:wrap;">
      <?php foreach ([''=>'Semua','RKT'=>'RKT','RKAT'=>'RKAT','Jurnal Mengajar'=>'Jurnal','Dokumen Kurikulum'=>'Kurikulum','Lainnya'=>'Lainnya'] as $kv=>$kl): ?>
        <a href="dokumen_pdf.php<?= $kv ? '?kategori='.urlencode($kv) : '' ?>" class="btn btn-sm <?= $kat_filter===$kv ? 'btn-primary' : 'btn-outline' ?>"><?= $kl ?></a>
      <?php endforeach; ?>
    </div>
  </div>
  <div class="table-wrap">
    <table>
      <thead><tr><th>Judul Dokumen</th><th>Kategori</th><th>TA</th><th>Diunggah Oleh</th><th>Aksi Baca Langsung</th></tr></thead>
      <tbody>
        <?php if (!$docs): ?>
          <tr><td colspan="5" style="text-align:center;color:var(--muted);">Belum ada dokumen PDF yang diunggah pada kategori ini.</td></tr>
        <?php else: foreach ($docs as $d): ?>
        <tr>
          <td><strong><?= h($d['judul']) ?></strong><br><small style="color:var(--muted);"><?= h($d['deskripsi']) ?></small></td>
          <td><span class="badge badge-red"><?= h($d['kategori']) ?></span></td>
          <td><?= h($d['tahun_ajaran']) ?></td>
          <td><?= h($d['pengunggah'] ?: '-') ?><br><small style="color:var(--muted);"><?= tanggal_indo(substr($d['created_at'],0,10)) ?></small></td>
          <td style="white-space:nowrap;">
            <button type="button" class="btn btn-info btn-sm" onclick="openPdfModal('../<?= h($d['nama_file']) ?>', <?= json_encode($d['judul']) ?>)">
              <i class="fa-solid fa-book-open-reader"></i> Baca Langsung
            </button>
            <a href="../<?= h($d['nama_file']) ?>" download class="btn btn-outline btn-sm" title="Download"><i class="fa-solid fa-download"></i></a>
            <?php if (has_role(['admin','kepsek'])): ?>
            <form method="POST" style="display:inline;" onsubmit="return confirm('Hapus dokumen PDF ini?')">
              <input type="hidden" name="act" value="hapus">
              <input type="hidden" name="id" value="<?= $d['id'] ?>">
              <button class="btn btn-danger btn-sm"><i class="fa-solid fa-trash"></i></button>
            </form>
            <?php endif; ?>
          </td>
        </tr>
        <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
