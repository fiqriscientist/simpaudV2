<?php
$page_title = 'Presensi & Rekap Siswa';
require_once __DIR__ . '/../includes/header.php';
require_roles(['admin', 'kepsek', 'walikelas', 'guru']);

$kelas_list = $pdo->query("SELECT * FROM kelas ORDER BY tingkat ASC, nama_kelas ASC")->fetchAll();
$kelas_id = (int)($_GET['kelas_id'] ?? ($kelas_list[0]['id'] ?? 0));
$tanggal = $_GET['tanggal'] ?? date('Y-m-d');
$bulan = $_GET['bulan'] ?? date('Y-m');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['act'] ?? '') === 'simpan_presensi') {
    $tgl_post = $_POST['tanggal'];
    $kls_post = (int)$_POST['kelas_id'];
    $statuses = $_POST['status'] ?? [];
    $kets = $_POST['ket'] ?? [];
    $stmt = $pdo->prepare("INSERT INTO presensi_siswa (siswa_id, kelas_id, tanggal, status, keterangan, input_by)
        VALUES (?,?,?,?,?,?) ON DUPLICATE KEY UPDATE status=VALUES(status), keterangan=VALUES(keterangan), input_by=VALUES(input_by)");
    foreach ($statuses as $sid => $st) {
        $stmt->execute([(int)$sid, $kls_post, $tgl_post, $st, trim($kets[$sid] ?? ''), $user['id']]);
    }
    flash_set('success', 'Presensi siswa tanggal ' . tanggal_indo($tgl_post) . ' berhasil disimpan!');
    header("Location: presensi_siswa.php?kelas_id={$kls_post}&tanggal={$tgl_post}&bulan=" . substr($tgl_post, 0, 7));
    exit;
}

// Ambil siswa di kelas terpilih
$stS = $pdo->prepare("SELECT s.*, p.status AS abs_status, p.keterangan AS abs_ket
    FROM siswa s
    LEFT JOIN presensi_siswa p ON p.siswa_id = s.id AND p.tanggal = ?
    WHERE s.kelas_id = ? AND s.status = 'aktif'
    ORDER BY s.nama_siswa ASC");
$stS->execute([$tanggal, $kelas_id]);
$siswa_kelas = $stS->fetchAll();

// Rekap bulanan kelas terpilih
$stR = $pdo->prepare("SELECT s.id, s.nis, s.nama_siswa,
    SUM(CASE WHEN p.status='H' THEN 1 ELSE 0 END) AS H,
    SUM(CASE WHEN p.status='I' THEN 1 ELSE 0 END) AS I,
    SUM(CASE WHEN p.status='S' THEN 1 ELSE 0 END) AS S,
    SUM(CASE WHEN p.status='A' THEN 1 ELSE 0 END) AS A,
    SUM(CASE WHEN p.status='T' THEN 1 ELSE 0 END) AS T,
    SUM(CASE WHEN p.status='P' THEN 1 ELSE 0 END) AS P
    FROM siswa s
    LEFT JOIN presensi_siswa p ON p.siswa_id = s.id AND DATE_FORMAT(p.tanggal, '%Y-%m') = ?
    WHERE s.kelas_id = ? AND s.status = 'aktif'
    GROUP BY s.id ORDER BY s.nama_siswa ASC");
$stR->execute([$bulan, $kelas_id]);
$rekap_bulanan = $stR->fetchAll();
?>
<div class="theme-banner">
  <div>
    <h2><i class="fa-solid fa-clipboard-user"></i> Presensi Harian &amp; Rekapitulasi Siswa</h2>
    <p>Input cepat ala PIESA (Hadir, Izin, Sakit, Alpha, Terlambat, Pulang Awal) &amp; cetak rekap berkop surat.</p>
  </div>
  <div>
    <a href="cetak_presensi_siswa.php?kelas_id=<?= $kelas_id ?>&bulan=<?= urlencode($bulan) ?>" target="_blank" class="btn" style="background:#fff;color:var(--primary);">
      <i class="fa-solid fa-print"></i> Cetak Rekap PDF + Kop Surat
    </a>
  </div>
</div>

<!-- FILTER BAR -->
<div class="card">
  <form method="GET" style="display:flex;gap:12px;flex-wrap:wrap;align-items:flex-end;">
    <div class="form-group" style="margin:0;min-width:200px;">
      <label>Pilih Kelas / Rombel</label>
      <select name="kelas_id" onchange="this.form.submit()">
        <?php foreach ($kelas_list as $k): ?>
          <option value="<?= $k['id'] ?>" <?= $kelas_id == $k['id'] ? 'selected' : '' ?>><?= h($k['nama_kelas']) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="form-group" style="margin:0;min-width:170px;">
      <label>Tanggal Input Presensi</label>
      <input type="date" name="tanggal" value="<?= h($tanggal) ?>" onchange="this.form.submit()">
    </div>
    <div class="form-group" style="margin:0;min-width:170px;">
      <label>Bulan Rekapitulasi</label>
      <input type="month" name="bulan" value="<?= h($bulan) ?>" onchange="this.form.submit()">
    </div>
    <button type="submit" class="btn btn-primary"><i class="fa-solid fa-magnifying-glass"></i> Tampilkan</button>
  </form>
</div>

<!-- FORM INPUT HARIAN CEPAT -->
<div class="card">
  <div class="card-title">
    <span><i class="fa-solid fa-check-double"></i> Input Presensi Harian &mdash; <?= h(tanggal_indo($tanggal, true)) ?></span>
    <button type="button" class="btn btn-success btn-sm" onclick="setSemuaHadir()"><i class="fa-solid fa-users"></i> Tandai Semua Hadir</button>
  </div>
  <?php if (!$siswa_kelas): ?>
    <p style="color:var(--muted);">Belum ada siswa aktif pada kelas ini.</p>
  <?php else: ?>
  <form method="POST">
    <input type="hidden" name="act" value="simpan_presensi">
    <input type="hidden" name="kelas_id" value="<?= $kelas_id ?>">
    <input type="hidden" name="tanggal" value="<?= h($tanggal) ?>">
    <div class="table-wrap">
      <table>
        <thead>
          <tr><th>No</th><th>NIS</th><th>Nama Siswa</th><th>Status Kehadiran</th><th>Catatan / Keterangan</th></tr>
        </thead>
        <tbody>
          <?php foreach ($siswa_kelas as $i => $s): $st = $s['abs_status'] ?: 'H'; ?>
          <tr>
            <td><?= $i+1 ?></td>
            <td><?= h($s['nis']) ?></td>
            <td><strong><?= h($s['nama_siswa']) ?></strong></td>
            <td>
              <div style="display:flex;gap:6px;flex-wrap:wrap;">
                <?php foreach (['H'=>'Hadir','I'=>'Izin','S'=>'Sakit','A'=>'Alpha','T'=>'Terlambat','P'=>'Pulang Awal'] as $code => $lbl): ?>
                <label style="display:inline-flex;align-items:center;gap:4px;padding:4px 9px;border-radius:8px;border:1px solid #CBD5E1;cursor:pointer;font-size:12.5px;font-weight:800;background:<?= $st===$code?'#FFF1F2':'#fff' ?>;">
                  <input type="radio" class="abs-radio" data-code="<?= $code ?>" name="status[<?= $s['id'] ?>]" value="<?= $code ?>" <?= $st===$code?'checked':'' ?>> <?= $lbl ?>
                </label>
                <?php endforeach; ?>
              </div>
            </td>
            <td><input type="text" name="ket[<?= $s['id'] ?>]" value="<?= h($s['abs_ket'] ?? '') ?>" placeholder="Opsional..." style="padding:6px 10px;"></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <button type="submit" class="btn btn-primary" style="margin-top:14px;"><i class="fa-solid fa-floppy-disk"></i> Simpan Presensi Hari Ini</button>
  </form>
  <?php endif; ?>
</div>

<!-- REKAP BULANAN -->
<div class="card">
  <div class="card-title">
    <span><i class="fa-solid fa-table"></i> Rekapitulasi Kehadiran Bulan <?= h($bulan) ?></span>
    <a href="cetak_presensi_siswa.php?kelas_id=<?= $kelas_id ?>&bulan=<?= urlencode($bulan) ?>" target="_blank" class="btn btn-info btn-sm"><i class="fa-solid fa-file-pdf"></i> Cetak Tabel Lengkap (Kop Surat)</a>
  </div>
  <div class="table-wrap">
    <table>
      <thead>
        <tr><th>No</th><th>NIS</th><th>Nama Siswa</th><th>Hadir (H)</th><th>Terlambat (T)</th><th>Izin (I)</th><th>Sakit (S)</th><th>Alpha (A)</th><th>Pulang Awal (P)</th><th>% Hadir</th></tr>
      </thead>
      <tbody>
        <?php foreach ($rekap_bulanan as $i => $r):
          $tot = $r['H']+$r['I']+$r['S']+$r['A']+$r['T']+$r['P'];
          $pct = $tot > 0 ? round(($r['H'] + $r['T']) / $tot * 100, 1) : 0;
        ?>
        <tr>
          <td><?= $i+1 ?></td>
          <td><?= h($r['nis']) ?></td>
          <td><strong><?= h($r['nama_siswa']) ?></strong></td>
          <td><span class="badge badge-green"><?= (int)$r['H'] ?></span></td>
          <td><span class="badge badge-purple"><?= (int)$r['T'] ?></span></td>
          <td><span class="badge badge-yellow"><?= (int)$r['I'] ?></span></td>
          <td><span class="badge badge-blue"><?= (int)$r['S'] ?></span></td>
          <td><span class="badge badge-red"><?= (int)$r['A'] ?></span></td>
          <td><span class="badge badge-gray"><?= (int)$r['P'] ?></span></td>
          <td><strong><?= $pct ?>%</strong></td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<script>
function setSemuaHadir() {
  document.querySelectorAll('input.abs-radio[data-code="H"]').forEach(r => r.checked = true);
}
</script>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
