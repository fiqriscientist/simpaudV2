<?php
$page_title = 'Rapor & Penilaian Perkembangan PAUD';
require_once __DIR__ . '/../includes/header.php';

$can_edit = has_role(['admin', 'kepsek', 'walikelas', 'guru']);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $can_edit) {
    $sid = (int)$_POST['siswa_id'];
    $pdo->prepare("INSERT INTO rapor_paud (siswa_id, tahun_ajaran_id, semester, nilai_agama, nilai_jati_diri, nilai_literasi, nilai_motorik, nilai_sosial, tinggi_badan, berat_badan, catatan_guru, saran_ortu, updated_by)
        VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)
        ON DUPLICATE KEY UPDATE nilai_agama=VALUES(nilai_agama), nilai_jati_diri=VALUES(nilai_jati_diri), nilai_literasi=VALUES(nilai_literasi),
        nilai_motorik=VALUES(nilai_motorik), nilai_sosial=VALUES(nilai_sosial), tinggi_badan=VALUES(tinggi_badan), berat_badan=VALUES(berat_badan),
        catatan_guru=VALUES(catatan_guru), saran_ortu=VALUES(saran_ortu), updated_by=VALUES(updated_by)")
        ->execute([
            $sid, $ta_aktif['id'], $ta_aktif['semester'],
            $_POST['nilai_agama'], $_POST['nilai_jati_diri'], $_POST['nilai_literasi'], $_POST['nilai_motorik'], $_POST['nilai_sosial'],
            trim($_POST['tinggi_badan']), trim($_POST['berat_badan']), trim($_POST['catatan_guru']), trim($_POST['saran_ortu']), $user['id']
        ]);
    flash_set('success', 'Rapor perkembangan simpel ananda berhasil disimpan dan langsung terlihat oleh Orang Tua!');
    header('Location: rapor_nilai.php?siswa_id=' . $sid);
    exit;
}

if ($role === 'ortu') {
    $stS = $pdo->prepare("SELECT s.*, k.nama_kelas, u.nama_lengkap AS wali FROM siswa s LEFT JOIN kelas k ON k.id=s.kelas_id LEFT JOIN users u ON u.id=k.wali_kelas_id WHERE s.ortu_user_id = ? AND s.status='aktif'");
    $stS->execute([$user['id']]);
    $siswa_list = $stS->fetchAll();
} else {
    $siswa_list = $pdo->query("SELECT s.*, k.nama_kelas, u.nama_lengkap AS wali FROM siswa s LEFT JOIN kelas k ON k.id=s.kelas_id LEFT JOIN users u ON u.id=k.wali_kelas_id WHERE s.status='aktif' ORDER BY k.tingkat, s.nama_siswa")->fetchAll();
}

$selected_sid = (int)($_GET['siswa_id'] ?? ($siswa_list[0]['id'] ?? 0));
$siswa_aktif = null;
foreach ($siswa_list as $sl) { if ((int)$sl['id'] === $selected_sid) $siswa_aktif = $sl; }

$rapor = null; $ekskul_nilai = []; $abs_summary = ['H'=>0,'S'=>0,'I'=>0,'A'=>0];
if ($siswa_aktif) {
    $stR = $pdo->prepare("SELECT * FROM rapor_paud WHERE siswa_id=? AND tahun_ajaran_id=? AND semester=? LIMIT 1");
    $stR->execute([$siswa_aktif['id'], $ta_aktif['id'], $ta_aktif['semester']]);
    $rapor = $stR->fetch();

    $stE = $pdo->prepare("SELECT n.*, e.nama_ekskul FROM nilai_ekskul n JOIN ekskul e ON e.id=n.ekskul_id WHERE n.siswa_id=? AND n.tahun_ajaran_id=? AND n.semester=?");
    $stE->execute([$siswa_aktif['id'], $ta_aktif['id'], $ta_aktif['semester']]);
    $ekskul_nilai = $stE->fetchAll();

    $stA = $pdo->prepare("SELECT status, COUNT(*) cnt FROM presensi_siswa WHERE siswa_id=? GROUP BY status");
    $stA->execute([$siswa_aktif['id']]);
    foreach ($stA->fetchAll() as $a) { if (isset($abs_summary[$a['status']])) $abs_summary[$a['status']] = (int)$a['cnt']; }
}

$aspek = [
    ['nilai_agama', 'Nilai Agama & Budi Pekerti', 'fa-mosque', '#10B981'],
    ['nilai_jati_diri', 'Jati Diri & Kemandirian', 'fa-child-reaching', '#F59E0B'],
    ['nilai_literasi', 'Dasar Literasi, Matematika & STEAM', 'fa-book-open', '#3B82F6'],
    ['nilai_motorik', 'Perkembangan Fisik & Motorik', 'fa-person-running', '#EC4899'],
    ['nilai_sosial', 'Sosial Emosional & Kerja Sama', 'fa-heart', '#8B5CF6'],
];
?>
<div class="theme-banner no-print">
  <div>
    <h2><i class="fa-solid fa-award"></i> Rapor Perkembangan Simpel PAUD</h2>
    <p>Format penilaian yang simpel, ceria, dan mudah dipahami Orang Tua — dilengkapi tombol Cetak Rapor PDF.</p>
  </div>
  <?php if ($siswa_aktif): ?>
    <button class="btn" style="background:#fff;color:var(--primary);" onclick="window.print()"><i class="fa-solid fa-print"></i> Cetak Rapor Utama PDF</button>
  <?php endif; ?>
</div>

<?php if (count($siswa_list) > 1 || $can_edit): ?>
<div class="card no-print">
  <form method="GET" style="display:flex;gap:12px;align-items:center;flex-wrap:wrap;">
    <label style="font-weight:800;">Pilih Ananda / Siswa:</label>
    <select name="siswa_id" onchange="this.form.submit()" style="max-width:320px;">
      <?php foreach ($siswa_list as $sl): ?>
        <option value="<?= $sl['id'] ?>" <?= $selected_sid == $sl['id'] ? 'selected' : '' ?>><?= h($sl['nama_siswa']) ?> (<?= h($sl['nama_kelas']) ?>)</option>
      <?php endforeach; ?>
    </select>
    <span class="badge badge-blue">TA <?= h($ta_aktif['nama']) ?> &bull; Semester <?= h($ta_aktif['semester']) ?></span>
  </form>
</div>
<?php endif; ?>

<?php if ($siswa_aktif): ?>
<!-- TAMPILAN RAPOR DIGITAL SIMPEL & SIAP CETAK PDF -->
<div class="card" id="raporArea">
  <div class="kop-surat">
    <img src="../<?= h($cfg['logo']) ?>" alt="Logo">
    <div class="kop-text">
      <h1><?= h($cfg['nama_sekolah']) ?></h1>
      <p><?= h($cfg['alamat']) ?> | NPSN: <?= h($cfg['npsn']) ?></p>
      <p><strong>LAPORAN PERKEMBANGAN ANANDA (RAPOR SIMPEL PAUD)</strong></p>
    </div>
  </div>

  <div style="display:grid;grid-template-columns:repeat(2,1fr);gap:8px;background:#F8FAFC;padding:14px;border-radius:12px;margin-bottom:16px;font-size:13.5px;">
    <div>Nama Ananda: <strong><?= h($siswa_aktif['nama_siswa']) ?></strong></div>
    <div>Tahun Pelajaran: <strong><?= h($ta_aktif['nama']) ?> (<?= h($ta_aktif['semester']) ?>)</strong></div>
    <div>NIS / Kelas: <strong><?= h($siswa_aktif['nis']) ?> / <?= h($siswa_aktif['nama_kelas']) ?></strong></div>
    <div>Tinggi / Berat Badan: <strong><?= h($rapor['tinggi_badan'] ?? '-') ?> / <?= h($rapor['berat_badan'] ?? '-') ?></strong></div>
  </div>

  <?php if (!$rapor): ?>
    <div class="alert alert-warning">Rapor semester ini belum diisi oleh Bunda Guru / Wali Kelas.</div>
  <?php else: ?>
    <h3 style="margin:0 0 10px;font-size:15px;">A. Capaian Perkembangan Utama</h3>
    <div class="grid grid-2" style="gap:10px;margin-bottom:16px;">
      <?php foreach ($aspek as [$col, $label, $ico, $clr]): $val = $rapor[$col] ?? 'BSH'; ?>
      <div style="border:1px solid #E2E8F0;border-left:5px solid <?= $clr ?>;border-radius:12px;padding:12px;display:flex;justify-content:space-between;align-items:center;gap:10px;">
        <div>
          <div style="font-weight:800;font-size:13.5px;"><i class="fa-solid <?= $ico ?>" style="color:<?= $clr ?>;"></i> <?= $label ?></div>
          <div style="font-size:12px;color:var(--muted);"><?= predikat_label($val) ?></div>
        </div>
        <div style="text-align:right;white-space:nowrap;">
          <span class="badge badge-green" style="font-size:13px;"><?= h($val) ?></span>
          <div style="font-size:12px;margin-top:2px;"><?= predikat_stars($val) ?></div>
        </div>
      </div>
      <?php endforeach; ?>
    </div>

    <h3 style="margin:0 0 10px;font-size:15px;">B. Kegiatan Ekstrakurikuler</h3>
    <?php if (!$ekskul_nilai): ?>
      <p style="font-size:13px;color:var(--muted);">Belum ada nilai ekstrakurikuler pada semester ini.</p>
    <?php else: ?>
      <div class="table-wrap" style="margin-bottom:16px;">
        <table>
          <thead><tr><th>Nama Ekskul</th><th>Capaian</th><th>Catatan Pembina</th></tr></thead>
          <tbody>
            <?php foreach ($ekskul_nilai as $en): ?>
            <tr>
              <td><strong><?= h($en['nama_ekskul']) ?></strong></td>
              <td><span class="badge badge-purple"><?= h($en['predikat']) ?></span> <?= predikat_stars($en['predikat']) ?></td>
              <td><?= h($en['catatan']) ?></td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>

    <div class="grid grid-2" style="gap:12px;margin-bottom:16px;">
      <div style="background:#ECFDF5;border:1px solid #A7F3D0;border-radius:12px;padding:12px;">
        <strong style="color:#065F46;">💬 Catatan Bunda Guru:</strong>
        <p style="margin:6px 0 0;font-size:13.5px;"><?= nl2br(h($rapor['catatan_guru'])) ?></p>
      </div>
      <div style="background:#FFFBEB;border:1px solid #FDE68A;border-radius:12px;padding:12px;">
        <strong style="color:#92400E;">🏡 Saran Pendampingan di Rumah (Untuk Ortu):</strong>
        <p style="margin:6px 0 0;font-size:13.5px;"><?= nl2br(h($rapor['saran_ortu'])) ?></p>
      </div>
    </div>

    <div style="background:#F8FAFC;border-radius:12px;padding:10px 14px;font-size:13px;margin-bottom:18px;">
      <strong>Rekap Kehadiran Ananda:</strong> Hadir: <strong><?= $abs_summary['H'] ?></strong> &bull; Sakit: <strong><?= $abs_summary['S'] ?></strong> &bull; Izin: <strong><?= $abs_summary['I'] ?></strong> &bull; Alpha: <strong><?= $abs_summary['A'] ?></strong>
    </div>

    <div style="display:flex;justify-content:space-between;padding:10px 24px 0;text-align:center;font-size:13px;">
      <div>Mengetahui,<br>Kepala Sekolah<br><br><br><strong><u><?= h($cfg['nama_kepsek']) ?></u></strong></div>
      <div>Orang Tua / Wali<br><br><br><br><strong><u>( .............................. )</u></strong></div>
      <div>Wali Kelas <?= h($siswa_aktif['nama_kelas']) ?><br><br><br><br><strong><u><?= h($siswa_aktif['wali'] ?: 'Bunda Guru') ?></u></strong></div>
    </div>
  <?php endif; ?>
</div>

<?php if ($can_edit): ?>
<!-- FORM INPUT / EDIT RAPOR (KHUSUS GURU/WALI/ADMIN) -->
<div class="card no-print">
  <h3 class="card-title"><i class="fa-solid fa-pen-to-square"></i> Form Input / Edit Nilai Simpel &mdash; <?= h($siswa_aktif['nama_siswa']) ?></h3>
  <form method="POST">
    <input type="hidden" name="siswa_id" value="<?= $siswa_aktif['id'] ?>">
    <div class="grid grid-3">
      <?php foreach ($aspek as [$col, $label]): $cur = $rapor[$col] ?? 'BSH'; ?>
      <div class="form-group">
        <label><?= $label ?></label>
        <select name="<?= $col ?>">
          <?php foreach (['BSB'=>'BSB (Sangat Baik ⭐⭐⭐⭐)','BSH'=>'BSH (Sesuai Harapan ⭐⭐⭐)','MB'=>'MB (Mulai Berkembang ⭐⭐)','BB'=>'BB (Belum Berkembang ⭐)'] as $pk=>$pl): ?>
            <option value="<?= $pk ?>" <?= $cur===$pk?'selected':'' ?>><?= $pl ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <?php endforeach; ?>
      <div class="form-group"><label>Tinggi Badan (cm)</label><input type="text" name="tinggi_badan" value="<?= h($rapor['tinggi_badan'] ?? '105 cm') ?>"></div>
      <div class="form-group"><label>Berat Badan (kg)</label><input type="text" name="berat_badan" value="<?= h($rapor['berat_badan'] ?? '17 kg') ?>"></div>
    </div>
    <div class="form-grid">
      <div class="form-group"><label>Catatan Positif Bunda Guru</label><textarea name="catatan_guru" rows="3"><?= h($rapor['catatan_guru'] ?? '') ?></textarea></div>
      <div class="form-group"><label>Saran untuk Orang Tua di Rumah</label><textarea name="saran_ortu" rows="3"><?= h($rapor['saran_ortu'] ?? '') ?></textarea></div>
    </div>
    <button type="submit" class="btn btn-primary"><i class="fa-solid fa-floppy-disk"></i> Simpan Rapor Simpel</button>
  </form>
</div>
<?php endif; endif; ?>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
