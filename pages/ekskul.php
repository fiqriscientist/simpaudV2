<?php
$page_title = 'Ekstrakurikuler & Penilaian Ekskul';
require_once __DIR__ . '/../includes/header.php';
require_roles(['admin', 'kepsek', 'walikelas', 'guru']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $act = $_POST['act'] ?? '';
    if ($act === 'simpan_ekskul') {
        $pdo->prepare("INSERT INTO ekskul (nama_ekskul, pembina_id, jadwal, deskripsi) VALUES (?,?,?,?)")
            ->execute([trim($_POST['nama_ekskul']), !empty($_POST['pembina_id']) ? (int)$_POST['pembina_id'] : null, trim($_POST['jadwal']), trim($_POST['deskripsi'])]);
        flash_set('success', 'Program ekstrakurikuler baru berhasil ditambahkan!');
    } elseif ($act === 'hapus_ekskul') {
        $pdo->prepare("DELETE FROM ekskul WHERE id = ?")->execute([(int)$_POST['id']]);
        flash_set('success', 'Ekstrakurikuler dihapus.');
    } elseif ($act === 'simpan_nilai') {
        $pdo->prepare("INSERT INTO nilai_ekskul (siswa_id, ekskul_id, tahun_ajaran_id, semester, predikat, catatan)
            VALUES (?,?,?,?,?,?) ON DUPLICATE KEY UPDATE predikat=VALUES(predikat), catatan=VALUES(catatan)")
            ->execute([(int)$_POST['siswa_id'], (int)$_POST['ekskul_id'], $ta_aktif['id'], $ta_aktif['semester'], $_POST['predikat'], trim($_POST['catatan'])]);
        flash_set('success', 'Nilai ekstrakurikuler siswa berhasil disimpan & otomatis tampil di Rapor Orang Tua!');
    } elseif ($act === 'hapus_nilai') {
        $pdo->prepare("DELETE FROM nilai_ekskul WHERE id = ?")->execute([(int)$_POST['id']]);
        flash_set('success', 'Nilai ekskul dihapus.');
    }
    header('Location: ekskul.php');
    exit;
}

$gtk_list = $pdo->query("SELECT id, nama_lengkap FROM users WHERE role != 'ortu' ORDER BY nama_lengkap ASC")->fetchAll();
$ekskul_list = $pdo->query("SELECT e.*, u.nama_lengkap AS pembina FROM ekskul e LEFT JOIN users u ON u.id=e.pembina_id ORDER BY e.nama_ekskul ASC")->fetchAll();
$siswa_list = $pdo->query("SELECT s.id, s.nama_siswa, k.nama_kelas FROM siswa s LEFT JOIN kelas k ON k.id=s.kelas_id WHERE s.status='aktif' ORDER BY k.tingkat, s.nama_siswa")->fetchAll();
$nilai_list = $pdo->prepare("SELECT n.*, s.nama_siswa, k.nama_kelas, e.nama_ekskul
    FROM nilai_ekskul n
    JOIN siswa s ON s.id=n.siswa_id
    LEFT JOIN kelas k ON k.id=s.kelas_id
    JOIN ekskul e ON e.id=n.ekskul_id
    WHERE n.tahun_ajaran_id=? AND n.semester=?
    ORDER BY s.nama_siswa ASC");
$nilai_list->execute([$ta_aktif['id'], $ta_aktif['semester']]);
$nilai_rows = $nilai_list->fetchAll();
?>
<div class="theme-banner">
  <div>
    <h2><i class="fa-solid fa-music"></i> Ekstrakurikuler PAUD &amp; Penilaian</h2>
    <p>Kelola daftar kegiatan ekskul (Tari, Mewarnai, Tahfidz, Drumband, dll) dan input capaian predikat siswa.</p>
  </div>
</div>

<div class="grid grid-2">
  <div class="card">
    <h3 class="card-title"><i class="fa-solid fa-plus-circle"></i> Tambah Kegiatan Ekstrakurikuler</h3>
    <form method="POST">
      <input type="hidden" name="act" value="simpan_ekskul">
      <div class="form-group"><label>Nama Ekstrakurikuler *</label><input type="text" name="nama_ekskul" required placeholder="Misal: Renang Ceria, Angklung, Bahasa Inggris"></div>
      <div class="form-grid">
        <div class="form-group">
          <label>Guru Pembina</label>
          <select name="pembina_id">
            <option value="">-- Pilih Pembina --</option>
            <?php foreach ($gtk_list as $g): ?><option value="<?= $g['id'] ?>"><?= h($g['nama_lengkap']) ?></option><?php endforeach; ?>
          </select>
        </div>
        <div class="form-group"><label>Jadwal Latihan</label><input type="text" name="jadwal" placeholder="Misal: Jumat, 09:00 - 10:00"></div>
      </div>
      <div class="form-group"><label>Deskripsi Kegiatan</label><input type="text" name="deskripsi" placeholder="Tujuan & aktivitas singkat..."></div>
      <button type="submit" class="btn btn-primary"><i class="fa-solid fa-floppy-disk"></i> Simpan Ekskul</button>
    </form>
  </div>

  <div class="card">
    <h3 class="card-title"><i class="fa-solid fa-star"></i> Input Nilai Ekstrakurikuler Siswa (<?= h($ta_aktif['nama']) ?> - <?= h($ta_aktif['semester']) ?>)</h3>
    <form method="POST">
      <input type="hidden" name="act" value="simpan_nilai">
      <div class="form-group">
        <label>Pilih Siswa *</label>
        <select name="siswa_id" required>
          <?php foreach ($siswa_list as $s): ?><option value="<?= $s['id'] ?>"><?= h($s['nama_siswa']) ?> (<?= h($s['nama_kelas']) ?>)</option><?php endforeach; ?>
        </select>
      </div>
      <div class="form-grid">
        <div class="form-group">
          <label>Pilih Ekskul *</label>
          <select name="ekskul_id" required>
            <?php foreach ($ekskul_list as $e): ?><option value="<?= $e['id'] ?>"><?= h($e['nama_ekskul']) ?></option><?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <label>Predikat Capaian *</label>
          <select name="predikat" required>
            <option value="BSB">BSB — Berkembang Sangat Baik (⭐⭐⭐⭐)</option>
            <option value="BSH" selected>BSH — Berkembang Sesuai Harapan (⭐⭐⭐)</option>
            <option value="MB">MB — Mulai Berkembang (⭐⭐)</option>
            <option value="BB">BB — Belum Berkembang (⭐)</option>
          </select>
        </div>
      </div>
      <div class="form-group"><label>Catatan Deskripsi untuk Orang Tua</label><textarea name="catatan" rows="2" placeholder="Ceritakan semangat & bakat ananda di ekskul ini..."></textarea></div>
      <button type="submit" class="btn btn-success"><i class="fa-solid fa-check"></i> Simpan Nilai Ekskul</button>
    </form>
  </div>
</div>

<div class="card">
  <h3 class="card-title">Daftar Program Ekstrakurikuler</h3>
  <div class="table-wrap">
    <table>
      <thead><tr><th>Nama Ekskul</th><th>Pembina</th><th>Jadwal</th><th>Deskripsi</th><th>Aksi</th></tr></thead>
      <tbody>
        <?php foreach ($ekskul_list as $e): ?>
        <tr>
          <td><strong><?= h($e['nama_ekskul']) ?></strong></td>
          <td><?= h($e['pembina'] ?: '-') ?></td>
          <td><?= h($e['jadwal']) ?></td>
          <td><?= h($e['deskripsi']) ?></td>
          <td>
            <form method="POST" onsubmit="return confirm('Hapus ekskul ini?')">
              <input type="hidden" name="act" value="hapus_ekskul"><input type="hidden" name="id" value="<?= $e['id'] ?>">
              <button class="btn btn-danger btn-sm"><i class="fa-solid fa-trash"></i></button>
            </form>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<div class="card">
  <h3 class="card-title">Daftar Nilai Ekskul Siswa Semester <?= h($ta_aktif['semester']) ?> (<?= h($ta_aktif['nama']) ?>)</h3>
  <div class="table-wrap">
    <table>
      <thead><tr><th>Nama Siswa</th><th>Kelas</th><th>Ekskul</th><th>Predikat</th><th>Catatan</th><th>Aksi</th></tr></thead>
      <tbody>
        <?php foreach ($nilai_rows as $n): ?>
        <tr>
          <td><strong><?= h($n['nama_siswa']) ?></strong></td>
          <td><?= h($n['nama_kelas']) ?></td>
          <td><span class="badge badge-purple"><?= h($n['nama_ekskul']) ?></span></td>
          <td><span class="badge badge-green"><?= h($n['predikat']) ?></span> <?= predikat_stars($n['predikat']) ?></td>
          <td><?= h($n['catatan']) ?></td>
          <td>
            <form method="POST" onsubmit="return confirm('Hapus nilai ini?')">
              <input type="hidden" name="act" value="hapus_nilai"><input type="hidden" name="id" value="<?= $n['id'] ?>">
              <button class="btn btn-danger btn-sm"><i class="fa-solid fa-trash"></i></button>
            </form>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
