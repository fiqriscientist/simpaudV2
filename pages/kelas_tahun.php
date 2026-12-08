<?php
$page_title = 'Tahun Ajaran (2025–2050) & Kelas';
require_once __DIR__ . '/../includes/header.php';
require_roles(['admin']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $act = $_POST['act'] ?? '';
    if ($act === 'aktifkan_ta') {
        $ta_id = (int)$_POST['tahun_ajaran_id'];
        $sem = $_POST['semester'] === 'Genap' ? 'Genap' : 'Ganjil';
        $pdo->exec("UPDATE tahun_ajaran SET is_aktif = 0");
        $pdo->prepare("UPDATE tahun_ajaran SET is_aktif = 1, semester = ? WHERE id = ?")->execute([$sem, $ta_id]);
        flash_set('success', 'Tahun Ajaran & Semester aktif berhasil diperbarui!');
    } elseif ($act === 'simpan_kelas') {
        $id = (int)($_POST['id'] ?? 0);
        $nama = trim($_POST['nama_kelas']);
        $tingkat = (int)$_POST['tingkat'];
        $wali = !empty($_POST['wali_kelas_id']) ? (int)$_POST['wali_kelas_id'] : null;
        if ($id > 0) {
            $pdo->prepare("UPDATE kelas SET nama_kelas=?, tingkat=?, wali_kelas_id=? WHERE id=?")->execute([$nama, $tingkat, $wali, $id]);
            flash_set('success', 'Data kelas berhasil diperbarui.');
        } else {
            $pdo->prepare("INSERT INTO kelas (nama_kelas, tingkat, wali_kelas_id, tahun_ajaran_id) VALUES (?,?,?,?)")->execute([$nama, $tingkat, $wali, $ta_aktif['id']]);
            flash_set('success', 'Kelas baru berhasil ditambahkan.');
        }
    } elseif ($act === 'hapus_kelas') {
        $pdo->prepare("DELETE FROM kelas WHERE id = ?")->execute([(int)$_POST['id']]);
        flash_set('success', 'Kelas berhasil dihapus.');
    }
    header('Location: kelas_tahun.php');
    exit;
}

$ta_list = $pdo->query("SELECT * FROM tahun_ajaran ORDER BY tahun_mulai ASC")->fetchAll();
$kelas_list = $pdo->query("SELECT k.*, u.nama_lengkap AS nama_wali, (SELECT COUNT(*) FROM siswa s WHERE s.kelas_id = k.id AND s.status='aktif') AS jml_siswa FROM kelas k LEFT JOIN users u ON u.id = k.wali_kelas_id ORDER BY k.tingkat ASC, k.nama_kelas ASC")->fetchAll();
$gtk_list = $pdo->query("SELECT id, nama_lengkap, role FROM users WHERE role IN ('walikelas','guru','kepsek') AND is_aktif=1 ORDER BY nama_lengkap ASC")->fetchAll();
?>
<div class="theme-banner">
  <div>
    <h2><i class="fa-solid fa-calendar-days"></i> Tahun Pelajaran (2025–2050) &amp; Kelas PAUD</h2>
    <p>Atur tahun ajaran aktif (tersedia lengkap hingga 2050) serta rombongan belajar &amp; wali kelas.</p>
  </div>
</div>

<div class="grid grid-2">
  <div class="card">
    <h3 class="card-title">Pengaturan Tahun Pelajaran Aktif (2025 s/d 2050)</h3>
    <div class="alert alert-info">
      <i class="fa-solid fa-circle-check"></i>
      <span>Aktif Sekarang: <strong><?= h($ta_aktif['nama']) ?> &mdash; Semester <?= h($ta_aktif['semester']) ?></strong></span>
    </div>
    <form method="POST">
      <input type="hidden" name="act" value="aktifkan_ta">
      <div class="form-group">
        <label>Pilih Tahun Pelajaran (2025/2026 s/d 2049/2050)</label>
        <select name="tahun_ajaran_id" required>
          <?php foreach ($ta_list as $ta): ?>
            <option value="<?= $ta['id'] ?>" <?= $ta['is_aktif'] ? 'selected' : '' ?>><?= h($ta['nama']) ?><?= $ta['is_aktif'] ? ' (AKTIF)' : '' ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group">
        <label>Semester Aktif</label>
        <select name="semester" required>
          <option value="Ganjil" <?= $ta_aktif['semester']==='Ganjil'?'selected':'' ?>>Semester Ganjil (Juli – Desember)</option>
          <option value="Genap" <?= $ta_aktif['semester']==='Genap'?'selected':'' ?>>Semester Genap (Januari – Juni)</option>
        </select>
      </div>
      <button type="submit" class="btn btn-primary"><i class="fa-solid fa-check"></i> Aktifkan Tahun Ajaran</button>
    </form>
  </div>

  <div class="card">
    <h3 class="card-title">Tambah Rombel / Kelas Baru</h3>
    <form method="POST">
      <input type="hidden" name="act" value="simpan_kelas">
      <div class="form-group">
        <label>Nama Kelas / Rombel *</label>
        <input type="text" name="nama_kelas" required placeholder="Contoh: KB Pelangi, TK A Bintang, TK B Ceria">
      </div>
      <div class="form-grid">
        <div class="form-group">
          <label>Tingkat / Kelompok Usia</label>
          <select name="tingkat">
            <option value="1">Tingkat 1 (KB / Playgroup)</option>
            <option value="2">Tingkat 2 (TK A)</option>
            <option value="3">Tingkat 3 (TK B / Persiapan Lulus)</option>
          </select>
        </div>
        <div class="form-group">
          <label>Wali Kelas</label>
          <select name="wali_kelas_id">
            <option value="">-- Pilih Wali Kelas --</option>
            <?php foreach ($gtk_list as $g): ?>
              <option value="<?= $g['id'] ?>"><?= h($g['nama_lengkap']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>
      <button type="submit" class="btn btn-success"><i class="fa-solid fa-plus"></i> Simpan Kelas</button>
    </form>
  </div>
</div>

<div class="card">
  <h3 class="card-title">Daftar Kelas / Rombel Aktif</h3>
  <div class="table-wrap">
    <table>
      <thead>
        <tr><th>No</th><th>Nama Kelas</th><th>Tingkat</th><th>Wali Kelas</th><th>Jumlah Siswa</th><th>Aksi</th></tr>
      </thead>
      <tbody>
        <?php foreach ($kelas_list as $i => $k): ?>
        <tr>
          <td><?= $i+1 ?></td>
          <td><strong><?= h($k['nama_kelas']) ?></strong></td>
          <td><span class="badge badge-blue">Tingkat <?= (int)$k['tingkat'] ?> <?= $k['tingkat']==1?'(KB)':($k['tingkat']==2?'(TK A)':'(TK B)') ?></span></td>
          <td><?= h($k['nama_wali'] ?? '-') ?></td>
          <td><strong><?= (int)$k['jml_siswa'] ?></strong> siswa</td>
          <td>
            <form method="POST" style="display:inline;" onsubmit="return confirm('Hapus kelas ini?')">
              <input type="hidden" name="act" value="hapus_kelas">
              <input type="hidden" name="id" value="<?= $k['id'] ?>">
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
