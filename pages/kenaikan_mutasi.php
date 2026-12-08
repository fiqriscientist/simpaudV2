<?php
$page_title = 'Kenaikan Kelas, Kelulusan & Mutasi Siswa';
require_once __DIR__ . '/../includes/header.php';
require_roles(['admin', 'kepsek']);

$kelas_list = $pdo->query("SELECT * FROM kelas ORDER BY tingkat ASC, nama_kelas ASC")->fetchAll();
$kelas_map = [];
foreach ($kelas_list as $k) $kelas_map[$k['id']] = $k['nama_kelas'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $act = $_POST['act'] ?? '';

    if ($act === 'naik_kelas') {
        $siswa_ids = $_POST['siswa_ids'] ?? [];
        $kelas_tujuan = (int)$_POST['kelas_tujuan'];
        $ta_baru = trim($_POST['tahun_ajaran_tujuan']) ?: $ta_aktif['nama'];
        if ($siswa_ids && $kelas_tujuan > 0) {
            $cnt = 0;
            foreach ($siswa_ids as $sid) {
                $sid = (int)$sid;
                $cur = $pdo->prepare("SELECT kelas_id FROM siswa WHERE id=?");
                $cur->execute([$sid]);
                $old_k = (int)$cur->fetchColumn();
                $pdo->prepare("UPDATE siswa SET kelas_id = ? WHERE id = ?")->execute([$kelas_tujuan, $sid]);
                $pdo->prepare("INSERT INTO riwayat_mutasi (siswa_id, jenis, kelas_asal, kelas_tujuan, tahun_ajaran, tanggal_mutasi, keterangan) VALUES (?,'naik_kelas',?,?,?,?,?)")
                    ->execute([$sid, $kelas_map[$old_k] ?? '-', $kelas_map[$kelas_tujuan] ?? '-', $ta_baru, date('Y-m-d'), 'Kenaikan kelas massal ganti tahun ajaran']);
                $cnt++;
            }
            flash_set('success', "Berhasil menaikkan {$cnt} siswa ke kelas " . ($kelas_map[$kelas_tujuan] ?? '') . ". Semua riwayat presensi, rapor & tabungan tetap aman!");
        }
    } elseif ($act === 'kelulusan') {
        $siswa_ids = $_POST['siswa_ids'] ?? [];
        $tahun_lulus = (int)($_POST['tahun_lulus'] ?: date('Y'));
        if ($siswa_ids) {
            $cnt = 0;
            foreach ($siswa_ids as $sid) {
                $sid = (int)$sid;
                $cur = $pdo->prepare("SELECT kelas_id FROM siswa WHERE id=?");
                $cur->execute([$sid]);
                $old_k = (int)$cur->fetchColumn();
                $pdo->prepare("UPDATE siswa SET status = 'lulus', tahun_lulus = ? WHERE id = ?")->execute([$tahun_lulus, $sid]);
                $pdo->prepare("INSERT INTO riwayat_mutasi (siswa_id, jenis, kelas_asal, kelas_tujuan, tahun_ajaran, tanggal_mutasi, keterangan) VALUES (?,'lulus',?,'LULUS / ALUMNI',?,?,?)")
                    ->execute([$sid, $kelas_map[$old_k] ?? '-', $ta_aktif['nama'], date('Y-m-d'), "Lulus PAUD Tahun {$tahun_lulus}"]);
                $cnt++;
            }
            flash_set('success', "Selamat! {$cnt} siswa berhasil diluluskan (Alumni {$tahun_lulus}). Data historis tersimpan aman.");
        }
    } elseif ($act === 'mutasi_keluar') {
        $sid = (int)$_POST['siswa_id'];
        $cur = $pdo->prepare("SELECT kelas_id FROM siswa WHERE id=?");
        $cur->execute([$sid]);
        $old_k = (int)$cur->fetchColumn();
        $pdo->prepare("UPDATE siswa SET status = 'mutasi_keluar' WHERE id = ?")->execute([$sid]);
        $pdo->prepare("INSERT INTO riwayat_mutasi (siswa_id, jenis, kelas_asal, tahun_ajaran, sekolah_asal_tujuan, tanggal_mutasi, no_surat, keterangan) VALUES (?,'mutasi_keluar',?,?,?,?,?,?)")
            ->execute([$sid, $kelas_map[$old_k] ?? '-', $ta_aktif['nama'], trim($_POST['sekolah_tujuan']), $_POST['tanggal_mutasi'], trim($_POST['no_surat']), trim($_POST['keterangan'])]);
        flash_set('success', 'Mutasi keluar siswa berhasil dicatat. Data riwayat tersimpan rapi.');
    } elseif ($act === 'mutasi_masuk') {
        $nis = trim($_POST['nis']);
        $nama = trim($_POST['nama_siswa']);
        $kid = (int)$_POST['kelas_id'];
        $pdo->prepare("INSERT INTO siswa (nis, nama_siswa, jenis_kelamin, kelas_id, no_hp_ortu, status, tahun_masuk) VALUES (?,?,?,?,?,'aktif',?)")
            ->execute([$nis, $nama, $_POST['jenis_kelamin'], $kid, trim($_POST['no_hp_ortu']), (int)date('Y')]);
        $new_sid = (int)$pdo->lastInsertId();
        $pdo->prepare("INSERT INTO riwayat_mutasi (siswa_id, jenis, kelas_tujuan, tahun_ajaran, sekolah_asal_tujuan, tanggal_mutasi, no_surat, keterangan) VALUES (?,'mutasi_masuk',?,?,?,?,?,?)")
            ->execute([$new_sid, $kelas_map[$kid] ?? '-', $ta_aktif['nama'], trim($_POST['sekolah_asal']), $_POST['tanggal_mutasi'], trim($_POST['no_surat']), trim($_POST['keterangan'])]);
        flash_set('success', 'Siswa mutasi masuk berhasil ditambahkan ke rombel aktif!');
    }
    header('Location: kenaikan_mutasi.php');
    exit;
}

$kelas_asal = (int)($_GET['kelas_asal'] ?? ($kelas_list[0]['id'] ?? 0));
$stS = $pdo->prepare("SELECT * FROM siswa WHERE kelas_id = ? AND status = 'aktif' ORDER BY nama_siswa ASC");
$stS->execute([$kelas_asal]);
$siswa_asal = $stS->fetchAll();

$all_aktif = $pdo->query("SELECT s.id, s.nis, s.nama_siswa, k.nama_kelas FROM siswa s LEFT JOIN kelas k ON k.id=s.kelas_id WHERE s.status='aktif' ORDER BY s.nama_siswa ASC")->fetchAll();
$riwayat = $pdo->query("SELECT r.*, s.nis, s.nama_siswa FROM riwayat_mutasi r JOIN siswa s ON s.id = r.siswa_id ORDER BY r.id DESC LIMIT 40")->fetchAll();
?>
<div class="theme-banner">
  <div>
    <h2><i class="fa-solid fa-graduation-cap"></i> Kenaikan Kelas, Kelulusan &amp; Mutasi Siswa</h2>
    <p>Proses ganti tahun ajaran aman: naikkan rombel, luluskan TK B, serta catat mutasi masuk/keluar tanpa kehilangan data.</p>
  </div>
</div>

<!-- KENAIKAN & KELULUSAN MASSAL -->
<div class="card">
  <h3 class="card-title"><i class="fa-solid fa-arrow-up-right-dots"></i> Kenaikan Kelas &amp; Kelulusan Massal per Rombel</h3>
  <form method="GET" style="margin-bottom:14px;display:flex;gap:10px;align-items:center;">
    <label style="font-weight:800;">Pilih Kelas Asal:</label>
    <select name="kelas_asal" onchange="this.form.submit()" style="max-width:250px;">
      <?php foreach ($kelas_list as $k): ?>
        <option value="<?= $k['id'] ?>" <?= $kelas_asal == $k['id'] ? 'selected' : '' ?>><?= h($k['nama_kelas']) ?></option>
      <?php endforeach; ?>
    </select>
  </form>

  <form method="POST" id="formProses">
    <div class="table-wrap" style="margin-bottom:14px;">
      <table>
        <thead>
          <tr><th style="width:40px;"><input type="checkbox" checked onclick="document.querySelectorAll('.chk-s').forEach(c=>c.checked=this.checked)"></th><th>NIS</th><th>Nama Siswa</th><th>L/P</th><th>Tahun Masuk</th></tr>
        </thead>
        <tbody>
          <?php if (!$siswa_asal): ?>
            <tr><td colspan="5" style="text-align:center;color:var(--muted);">Tidak ada siswa aktif di kelas ini.</td></tr>
          <?php else: foreach ($siswa_asal as $s): ?>
          <tr>
            <td><input type="checkbox" class="chk-s" name="siswa_ids[]" value="<?= $s['id'] ?>" checked style="width:17px;height:17px;"></td>
            <td><?= h($s['nis']) ?></td>
            <td><strong><?= h($s['nama_siswa']) ?></strong></td>
            <td><?= h($s['jenis_kelamin']) ?></td>
            <td><?= h($s['tahun_masuk']) ?></td>
          </tr>
          <?php endforeach; endif; ?>
        </tbody>
      </table>
    </div>

    <div class="grid grid-2">
      <div style="background:#EFF6FF;border:1px solid #BFDBFE;border-radius:14px;padding:14px;">
        <strong style="color:#1E40AF;">Opsi A: Naikkan ke Kelas Tujuan</strong>
        <div class="form-group" style="margin-top:8px;">
          <label>Kelas Tujuan</label>
          <select name="kelas_tujuan">
            <?php foreach ($kelas_list as $k): ?>
              <option value="<?= $k['id'] ?>"><?= h($k['nama_kelas']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <label>Tahun Ajaran Baru</label>
          <input type="text" name="tahun_ajaran_tujuan" value="<?= h($ta_aktif['nama']) ?>">
        </div>
        <button type="submit" name="act" value="naik_kelas" class="btn btn-info" onclick="return confirm('Proses kenaikan kelas siswa terpilih?')"><i class="fa-solid fa-angles-up"></i> Proses Kenaikan Kelas</button>
      </div>

      <div style="background:#ECFDF5;border:1px solid #A7F3D0;border-radius:14px;padding:14px;">
        <strong style="color:#065F46;">Opsi B: Luluskan Siswa (Khusus TK B / Tingkat Akhir)</strong>
        <div class="form-group" style="margin-top:8px;">
          <label>Tahun Kelulusan</label>
          <input type="number" name="tahun_lulus" value="<?= date('Y') ?>" min="2025" max="2050">
        </div>
        <button type="submit" name="act" value="kelulusan" class="btn btn-success" onclick="return confirm('Yakin meluluskan siswa terpilih menjadi Alumni?')"><i class="fa-solid fa-graduation-cap"></i> Proses Kelulusan</button>
      </div>
    </div>
  </form>
</div>

<!-- MUTASI MASUK & KELUAR -->
<div class="grid grid-2">
  <div class="card">
    <h3 class="card-title"><i class="fa-solid fa-right-to-bracket" style="color:#10B981;"></i> Mutasi Masuk (Pindahan dari Sekolah Lain)</h3>
    <form method="POST">
      <input type="hidden" name="act" value="mutasi_masuk">
      <div class="form-grid">
        <div class="form-group"><label>NIS Baru *</label><input type="text" name="nis" required></div>
        <div class="form-group"><label>Nama Siswa *</label><input type="text" name="nama_siswa" required></div>
        <div class="form-group"><label>L/P</label><select name="jenis_kelamin"><option value="L">Laki-laki</option><option value="P">Perempuan</option></select></div>
        <div class="form-group"><label>Masuk ke Kelas *</label><select name="kelas_id"><?php foreach ($kelas_list as $k): ?><option value="<?= $k['id'] ?>"><?= h($k['nama_kelas']) ?></option><?php endforeach; ?></select></div>
        <div class="form-group"><label>Sekolah Asal *</label><input type="text" name="sekolah_asal" required placeholder="TK/PAUD asal..."></div>
        <div class="form-group"><label>No. HP Ortu</label><input type="text" name="no_hp_ortu"></div>
        <div class="form-group"><label>Tanggal Mutasi</label><input type="date" name="tanggal_mutasi" value="<?= date('Y-m-d') ?>"></div>
        <div class="form-group"><label>No. Surat Pindah</label><input type="text" name="no_surat"></div>
      </div>
      <div class="form-group"><label>Keterangan</label><input type="text" name="keterangan" placeholder="Alasan pindah masuk..."></div>
      <button type="submit" class="btn btn-success"><i class="fa-solid fa-plus"></i> Simpan Mutasi Masuk</button>
    </form>
  </div>

  <div class="card">
    <h3 class="card-title"><i class="fa-solid fa-right-from-bracket" style="color:#EF4444;"></i> Mutasi Keluar (Pindah Sekolah)</h3>
    <form method="POST">
      <input type="hidden" name="act" value="mutasi_keluar">
      <div class="form-group">
        <label>Pilih Siswa Aktif *</label>
        <select name="siswa_id" required>
          <?php foreach ($all_aktif as $a): ?>
            <option value="<?= $a['id'] ?>"><?= h($a['nama_siswa']) ?> (<?= h($a['nis']) ?> - <?= h($a['nama_kelas']) ?>)</option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-grid">
        <div class="form-group"><label>Sekolah Tujuan *</label><input type="text" name="sekolah_tujuan" required placeholder="PAUD/TK tujuan..."></div>
        <div class="form-group"><label>Tanggal Mutasi</label><input type="date" name="tanggal_mutasi" value="<?= date('Y-m-d') ?>"></div>
      </div>
      <div class="form-group"><label>No. Surat Pindah</label><input type="text" name="no_surat"></div>
      <div class="form-group"><label>Alasan / Keterangan</label><input type="text" name="keterangan" placeholder="Misal: Mengikuti kepindahan domisili orang tua"></div>
      <button type="submit" class="btn btn-danger" onclick="return confirm('Catat siswa ini sebagai Mutasi Keluar?')"><i class="fa-solid fa-check"></i> Simpan Mutasi Keluar</button>
    </form>
  </div>
</div>

<!-- RIWAYAT MUTASI -->
<div class="card">
  <h3 class="card-title">Log Riwayat Kenaikan, Kelulusan &amp; Mutasi</h3>
  <div class="table-wrap">
    <table>
      <thead><tr><th>Tanggal</th><th>Jenis</th><th>Siswa</th><th>Asal &rarr; Tujuan</th><th>Sekolah Asal/Tujuan</th><th>No. Surat &amp; Ket</th></tr></thead>
      <tbody>
        <?php if (!$riwayat): ?>
          <tr><td colspan="6" style="text-align:center;color:var(--muted);">Belum ada riwayat kenaikan/mutasi.</td></tr>
        <?php else: foreach ($riwayat as $rw): ?>
        <tr>
          <td><?= tanggal_indo($rw['tanggal_mutasi']) ?></td>
          <td><span class="badge <?= $rw['jenis']==='lulus'?'badge-green':($rw['jenis']==='naik_kelas'?'badge-blue':($rw['jenis']==='mutasi_masuk'?'badge-purple':'badge-red')) ?>"><?= strtoupper(str_replace('_',' ',$rw['jenis'])) ?></span></td>
          <td><strong><?= h($rw['nama_siswa']) ?></strong> (<?= h($rw['nis']) ?>)</td>
          <td><?= h($rw['kelas_asal'] ?: '-') ?> &rarr; <?= h($rw['kelas_tujuan'] ?: '-') ?></td>
          <td><?= h($rw['sekolah_asal_tujuan'] ?: '-') ?></td>
          <td><?= h($rw['no_surat'] ?: '-') ?> &bull; <?= h($rw['keterangan']) ?></td>
        </tr>
        <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
