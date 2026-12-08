<?php
$page_title = 'Papan Karya Siswa (LMS Galeri)';
require_once __DIR__ . '/../includes/header.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $act = $_POST['act'] ?? '';
    if ($act === 'buat_tugas' && has_role(['admin','kepsek','walikelas','guru'])) {
        $pdo->prepare("INSERT INTO lms_tugas (judul, kelas_id, deskripsi, tanggal_deadline, created_by) VALUES (?,?,?,?,?)")
            ->execute([trim($_POST['judul']), !empty($_POST['kelas_id']) ? (int)$_POST['kelas_id'] : null, trim($_POST['deskripsi']), $_POST['tanggal_deadline'] ?: null, $user['id']]);
        flash_set('success', 'Tugas Papan Karya baru berhasil dipublikasikan!');
    } elseif ($act === 'upload_karya') {
        if (!empty($_FILES['file_karya']['name']) && $_FILES['file_karya']['error'] === UPLOAD_ERR_OK) {
            $ext = strtolower(pathinfo($_FILES['file_karya']['name'], PATHINFO_EXTENSION));
            if (in_array($ext, ['jpg','jpeg','png','webp','gif'], true)) {
                $fname = 'karya_' . time() . '_' . rand(100,999) . '.' . $ext;
                move_uploaded_file($_FILES['file_karya']['tmp_name'], __DIR__ . '/../uploads/karya/' . $fname);
                $pdo->prepare("INSERT INTO lms_karya (tugas_id, siswa_id, judul_karya, deskripsi, file_karya, uploaded_by) VALUES (?,?,?,?,?,?)")
                    ->execute([!empty($_POST['tugas_id']) ? (int)$_POST['tugas_id'] : null, (int)$_POST['siswa_id'], trim($_POST['judul_karya']), trim($_POST['deskripsi']), 'uploads/karya/' . $fname, $user['id']]);
                flash_set('success', 'Hebat! Foto karya ananda berhasil tampil di Galeri Papan Karya Siswa!');
            } else {
                flash_set('danger', 'Format karya harus berupa gambar (JPG, PNG, WEBP).');
            }
        }
    } elseif ($act === 'hapus_karya' && has_role(['admin','kepsek','walikelas','guru'])) {
        $id = (int)$_POST['id'];
        $st = $pdo->prepare("SELECT file_karya FROM lms_karya WHERE id=?");
        $st->execute([$id]);
        $f = $st->fetchColumn();
        if ($f && file_exists(__DIR__ . '/../' . $f)) @unlink(__DIR__ . '/../' . $f);
        $pdo->prepare("DELETE FROM lms_karya WHERE id=?")->execute([$id]);
        flash_set('success', 'Karya berhasil dihapus dari galeri.');
    }
    header('Location: lms_karya.php');
    exit;
}

$kelas_list = $pdo->query("SELECT * FROM kelas ORDER BY tingkat ASC")->fetchAll();
$tugas_list = $pdo->query("SELECT t.*, k.nama_kelas FROM lms_tugas t LEFT JOIN kelas k ON k.id=t.kelas_id ORDER BY t.id DESC")->fetchAll();

if ($role === 'ortu') {
    $stS = $pdo->prepare("SELECT id, nama_siswa FROM siswa WHERE ortu_user_id = ? AND status='aktif'");
    $stS->execute([$user['id']]);
    $siswa_opt = $stS->fetchAll();
} else {
    $siswa_opt = $pdo->query("SELECT s.id, s.nama_siswa, k.nama_kelas FROM siswa s LEFT JOIN kelas k ON k.id=s.kelas_id WHERE s.status='aktif' ORDER BY s.nama_siswa ASC")->fetchAll();
}

$karya_list = $pdo->query("SELECT ky.*, s.nama_siswa, k.nama_kelas, t.judul AS judul_tugas
    FROM lms_karya ky
    JOIN siswa s ON s.id = ky.siswa_id
    LEFT JOIN kelas k ON k.id = s.kelas_id
    LEFT JOIN lms_tugas t ON t.id = ky.tugas_id
    ORDER BY ky.id DESC")->fetchAll();
?>
<div class="theme-banner">
  <div>
    <h2><i class="fa-solid fa-images"></i> Papan Karya Siswa (LMS Sederhana &amp; Galeri)</h2>
    <p>Ruang pamer kreativitas anak PAUD! Kumpulkan foto tugas/karya ananda dan semua orang tua serta guru dapat mengapresiasinya di Galeri.</p>
  </div>
  <button class="btn" style="background:#fff;color:var(--primary);" onclick="openModal('modalUploadKarya')">
    <i class="fa-solid fa-cloud-arrow-up"></i> Unggah Karya Siswa
  </button>
</div>

<div class="grid grid-2">
  <!-- DAFTAR TUGAS KARYA AKTIF -->
  <div class="card">
    <h3 class="card-title">
      <span><i class="fa-solid fa-palette" style="color:#F59E0B;"></i> Tema / Tugas Karya Terbaru</span>
      <?php if (has_role(['admin','kepsek','walikelas','guru'])): ?>
        <button class="btn btn-primary btn-sm" onclick="openModal('modalTugas')"><i class="fa-solid fa-plus"></i> Buat Tema Tugas</button>
      <?php endif; ?>
    </h3>
    <?php if (!$tugas_list): ?>
      <p style="color:var(--muted);">Belum ada tugas karya.</p>
    <?php else: foreach ($tugas_list as $tg): ?>
      <div style="padding:12px;background:#FFFBEB;border:1px solid #FDE68A;border-radius:12px;margin-bottom:10px;">
        <div style="display:flex;justify-content:space-between;gap:8px;flex-wrap:wrap;">
          <strong><?= h($tg['judul']) ?></strong>
          <span class="badge badge-purple"><?= h($tg['nama_kelas'] ?: 'Semua Kelas') ?></span>
        </div>
        <p style="margin:6px 0;font-size:13px;color:#475569;"><?= h($tg['deskripsi']) ?></p>
        <small style="color:#B45309;font-weight:700;"><i class="fa-regular fa-clock"></i> Batas Kumpul: <?= tanggal_indo((string)$tg['tanggal_deadline']) ?></small>
      </div>
    <?php endforeach; endif; ?>
  </div>

  <!-- INFO SINGKAT -->
  <div class="card" style="background:linear-gradient(135deg,#FFF1F2,#EFF6FF);border-color:#FECDD3;">
    <h3 class="card-title"><i class="fa-solid fa-star" style="color:#F59E0B;"></i> Cara Mengumpulkan Karya</h3>
    <ol style="margin:0;padding-left:20px;line-height:1.8;font-size:13.5px;">
      <li>Lihat tema tugas dari Bunda Guru di kotak sebelah kiri.</li>
      <li>Foto hasil gambar, kolase, hasta karya, atau prakarya ananda dengan jelas.</li>
      <li>Klik tombol <strong>"Unggah Karya Siswa"</strong> di atas, pilih nama ananda, lalu unggah fotonya.</li>
      <li>Karya langsung tampil indah di <strong>Galeri Papan Karya PAUD</strong> di bawah ini dan bisa diberi bintang apresiasi oleh semua orang!</li>
    </ol>
  </div>
</div>

<!-- GALERI PAPAN KARYA -->
<div class="card">
  <h3 class="card-title"><span><i class="fa-solid fa-sparkles" style="color:var(--primary);"></i> Galeri Karya Ananda PAUD (<?= count($karya_list) ?> Karya)</span></h3>
  <?php if (!$karya_list): ?>
    <div style="text-align:center;padding:36px;color:var(--muted);">
      <i class="fa-solid fa-paintbrush" style="font-size:40px;opacity:0.4;margin-bottom:10px;"></i>
      <p>Belum ada karya yang diunggah. Jadilah yang pertama memajang karya hebat ananda di sini!</p>
    </div>
  <?php else: ?>
    <div class="gallery-grid">
      <?php foreach ($karya_list as $ky): ?>
      <div class="karya-card">
        <a href="../<?= h($ky['file_karya']) ?>" target="_blank"><img class="karya-img" src="../<?= h($ky['file_karya']) ?>" alt="<?= h($ky['judul_karya']) ?>"></a>
        <div class="karya-body">
          <div class="karya-title"><?= h($ky['judul_karya']) ?></div>
          <div class="karya-meta">
            <strong><?= h($ky['nama_siswa']) ?></strong> &bull; <?= h($ky['nama_kelas'] ?: '-') ?>
            <?php if ($ky['judul_tugas']): ?><br><span class="badge badge-blue" style="margin-top:4px;"><?= h($ky['judul_tugas']) ?></span><?php endif; ?>
          </div>
          <p style="font-size:13px;color:#475569;margin:0 0 12px;flex:1;"><?= h($ky['deskripsi']) ?></p>
          <div style="display:flex;justify-content:space-between;align-items:center;">
            <button type="button" class="btn btn-warning btn-sm" onclick="beriBintang(<?= $ky['id'] ?>, this)">
              <i class="fa-solid fa-star"></i> Apresiasi (<span class="lk-cnt"><?= (int)$ky['likes_count'] ?></span>)
            </button>
            <?php if (has_role(['admin','kepsek','walikelas','guru'])): ?>
            <form method="POST" onsubmit="return confirm('Hapus karya ini?')">
              <input type="hidden" name="act" value="hapus_karya">
              <input type="hidden" name="id" value="<?= $ky['id'] ?>">
              <button class="btn btn-danger btn-sm"><i class="fa-solid fa-trash"></i></button>
            </form>
            <?php endif; ?>
          </div>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</div>

<!-- MODAL UPLOAD KARYA -->
<div class="modal-backdrop" id="modalUploadKarya">
  <div class="modal-box">
    <div class="modal-header">
      <h3><i class="fa-solid fa-cloud-arrow-up"></i> Unggah Foto Karya Ananda</h3>
      <button class="modal-close" onclick="closeModal('modalUploadKarya')">&times;</button>
    </div>
    <div class="modal-body">
      <form method="POST" enctype="multipart/form-data">
        <input type="hidden" name="act" value="upload_karya">
        <div class="form-group">
          <label>Nama Ananda / Siswa *</label>
          <select name="siswa_id" required>
            <?php foreach ($siswa_opt as $so): ?>
              <option value="<?= $so['id'] ?>"><?= h($so['nama_siswa']) ?><?= !empty($so['nama_kelas']) ? ' (' . h($so['nama_kelas']) . ')' : '' ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <label>Terkait Tugas Karya (Opsional)</label>
          <select name="tugas_id">
            <option value="">-- Karya Bebas / Kreativitas Mandiri --</option>
            <?php foreach ($tugas_list as $tg): ?>
              <option value="<?= $tg['id'] ?>"><?= h($tg['judul']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group"><label>Judul Karya *</label><input type="text" name="judul_karya" required placeholder="Misal: Kupu-Kupu Warna Warni Karya Aisyah"></div>
        <div class="form-group"><label>Cerita Singkat tentang Karya</label><textarea name="deskripsi" rows="2" placeholder="Ceritakan proses membuat karya..."></textarea></div>
        <div class="form-group"><label>Pilih Foto Karya (JPG/PNG/WEBP) *</label><input type="file" name="file_karya" accept="image/*" required></div>
        <button type="submit" class="btn btn-primary" style="width:100%;">Pajang ke Galeri Papan Karya</button>
      </form>
    </div>
  </div>
</div>

<!-- MODAL BUAT TUGAS (GURU/ADMIN) -->
<div class="modal-backdrop" id="modalTugas">
  <div class="modal-box">
    <div class="modal-header">
      <h3><i class="fa-solid fa-plus"></i> Buat Tema / Tugas Karya Baru</h3>
      <button class="modal-close" onclick="closeModal('modalTugas')">&times;</button>
    </div>
    <div class="modal-body">
      <form method="POST">
        <input type="hidden" name="act" value="buat_tugas">
        <div class="form-group"><label>Judul Tema Tugas *</label><input type="text" name="judul" required placeholder="Misal: Melukis Pelangi dengan Finger Painting"></div>
        <div class="form-grid">
          <div class="form-group">
            <label>Untuk Kelas</label>
            <select name="kelas_id">
              <option value="">Semua Kelas PAUD</option>
              <?php foreach ($kelas_list as $k): ?><option value="<?= $k['id'] ?>"><?= h($k['nama_kelas']) ?></option><?php endforeach; ?>
            </select>
          </div>
          <div class="form-group"><label>Batas Pengumpulan</label><input type="date" name="tanggal_deadline" value="<?= date('Y-m-d', strtotime('+7 days')) ?>"></div>
        </div>
        <div class="form-group"><label>Instruksi untuk Anak &amp; Orang Tua</label><textarea name="deskripsi" rows="3"></textarea></div>
        <button type="submit" class="btn btn-primary" style="width:100%;">Publikasikan Tugas Karya</button>
      </form>
    </div>
  </div>
</div>

<script>
function beriBintang(id, btn) {
  const fd = new FormData();
  fd.append('id', id);
  fetch('../api/toggle_like.php', { method: 'POST', body: fd })
    .then(r => r.json())
    .then(d => { if (d.ok) btn.querySelector('.lk-cnt').textContent = d.likes; });
}
</script>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
