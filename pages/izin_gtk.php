<?php
$page_title = 'Perizinan & Sakit GTK (Auto-Sync Presensi)';
require_once __DIR__ . '/../includes/header.php';
require_roles(['admin', 'kepsek', 'bendahara', 'walikelas', 'guru']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $act = $_POST['act'] ?? '';

    if ($act === 'ajukan') {
        $jenis = in_array($_POST['jenis'], ['Izin','Sakit','Cuti'], true) ? $_POST['jenis'] : 'Izin';
        $tgl_mulai = $_POST['tanggal_mulai'];
        $tgl_selesai = $_POST['tanggal_selesai'] ?: $tgl_mulai;
        if ($tgl_selesai < $tgl_mulai) $tgl_selesai = $tgl_mulai;
        $alasan = trim($_POST['alasan']);

        $bukti_path = null;
        if (!empty($_FILES['bukti']['name']) && $_FILES['bukti']['error'] === UPLOAD_ERR_OK) {
            $ext = strtolower(pathinfo($_FILES['bukti']['name'], PATHINFO_EXTENSION));
            if (in_array($ext, ['jpg','jpeg','png','webp','pdf'], true)) {
                $fname = 'izin_' . $user['id'] . '_' . time() . '.' . $ext;
                move_uploaded_file($_FILES['bukti']['tmp_name'], __DIR__ . '/../uploads/izin/' . $fname);
                $bukti_path = 'uploads/izin/' . $fname;
            }
        }

        $pdo->prepare("INSERT INTO izin_gtk (user_id, jenis, tanggal_mulai, tanggal_selesai, alasan, bukti_file) VALUES (?,?,?,?,?,?)")
            ->execute([$user['id'], $jenis, $tgl_mulai, $tgl_selesai, $alasan, $bukti_path]);
        flash_set('success', 'Pengajuan ' . $jenis . ' berhasil dikirim ke Kepala Sekolah / Admin Utama untuk persetujuan!');
        header('Location: izin_gtk.php');
        exit;
    }

    if ($act === 'keputusan' && has_role(['admin', 'kepsek'])) {
        $id = (int)$_POST['id'];
        $keputusan = $_POST['status'] === 'disetujui' ? 'disetujui' : 'ditolak';
        $catatan = trim($_POST['catatan_approver'] ?? '');

        $st = $pdo->prepare("SELECT * FROM izin_gtk WHERE id = ?");
        $st->execute([$id]);
        $row = $st->fetch();

        if ($row) {
            $pdo->prepare("UPDATE izin_gtk SET status=?, approved_by=?, approved_at=NOW(), catatan_approver=? WHERE id=?")
                ->execute([$keputusan, $user['id'], $catatan, $id]);

            // AUTO-SYNC KE PRESENSI GTK JIKA DISETUJUI!
            if ($keputusan === 'disetujui') {
                $status_presensi = ($row['jenis'] === 'Sakit') ? 'Sakit' : 'Izin';
                $curr = strtotime($row['tanggal_mulai']);
                $end = strtotime($row['tanggal_selesai']);
                $ins = $pdo->prepare("INSERT INTO presensi_gtk (user_id, tanggal, status, keterangan, izin_id)
                    VALUES (?,?,?,?,?) ON DUPLICATE KEY UPDATE status=VALUES(status), keterangan=VALUES(keterangan), izin_id=VALUES(izin_id)");
                while ($curr <= $end) {
                    $d = date('Y-m-d', $curr);
                    $ins->execute([$row['user_id'], $d, $status_presensi, "Otomatis dari {$row['jenis']} disetujui: {$row['alasan']}", $row['id']]);
                    $curr = strtotime('+1 day', $curr);
                }
                flash_set('success', "Pengajuan DISETUJUI! Presensi GTK otomatis tercatat sebagai '{$status_presensi}' dari " . tanggal_indo($row['tanggal_mulai']) . " s/d " . tanggal_indo($row['tanggal_selesai']) . ".");
            } else {
                flash_set('warning', 'Pengajuan izin/sakit ditolak.');
            }
        }
        header('Location: izin_gtk.php');
        exit;
    }
}

$is_approver = has_role(['admin', 'kepsek']);
$sql = "SELECT i.*, u.nama_lengkap, u.jabatan, a.nama_lengkap AS approver_nama
        FROM izin_gtk i
        JOIN users u ON u.id = i.user_id
        LEFT JOIN users a ON a.id = i.approved_by";
if (!$is_approver) {
    $sql .= " WHERE i.user_id = " . (int)$user['id'];
}
$sql .= " ORDER BY FIELD(i.status,'pending','disetujui','ditolak'), i.created_at DESC";
$list = $pdo->query($sql)->fetchAll();
?>
<div class="theme-banner">
  <div>
    <h2><i class="fa-solid fa-envelope-open-text"></i> Pengajuan Izin / Sakit GTK</h2>
    <p>Upload surat keterangan/bukti, pilih rentang tanggal. Jika disetujui Kepsek/Admin, presensi otomatis tertulis Izin/Sakit.</p>
  </div>
</div>

<div class="card">
  <h3 class="card-title"><i class="fa-solid fa-paper-plane"></i> Form Ajukan Izin / Sakit</h3>
  <form method="POST" enctype="multipart/form-data">
    <input type="hidden" name="act" value="ajukan">
    <div class="grid grid-3">
      <div class="form-group">
        <label>Jenis Pengajuan *</label>
        <select name="jenis" required>
          <option value="Izin">Izin</option>
          <option value="Sakit">Sakit</option>
          <option value="Cuti">Cuti</option>
        </select>
      </div>
      <div class="form-group">
        <label>Dari Tanggal *</label>
        <input type="date" name="tanggal_mulai" required value="<?= date('Y-m-d') ?>">
      </div>
      <div class="form-group">
        <label>Sampai Tanggal *</label>
        <input type="date" name="tanggal_selesai" required value="<?= date('Y-m-d') ?>">
      </div>
    </div>
    <div class="form-grid">
      <div class="form-group">
        <label>Keterangan / Alasan *</label>
        <textarea name="alasan" rows="2" required placeholder="Jelaskan alasan izin atau sakit..."></textarea>
      </div>
      <div class="form-group">
        <label>Upload Bukti (Surat Dokter / Foto / PDF)</label>
        <input type="file" name="bukti" accept=".jpg,.jpeg,.png,.webp,.pdf">
        <small style="color:var(--muted);">Format: JPG, PNG, atau PDF.</small>
      </div>
    </div>
    <button type="submit" class="btn btn-primary"><i class="fa-solid fa-paper-plane"></i> Kirim Pengajuan ke Kepala Sekolah / Admin</button>
  </form>
</div>

<div class="card">
  <h3 class="card-title"><?= $is_approver ? 'Inbox Persetujuan Izin / Sakit Seluruh GTK' : 'Riwayat Pengajuan Saya' ?></h3>
  <div class="table-wrap">
    <table>
      <thead>
        <tr><th>GTK</th><th>Jenis &amp; Rentang Tanggal</th><th>Alasan &amp; Bukti</th><th>Status</th><?= $is_approver ? '<th>Aksi Persetujuan</th>' : '' ?></tr>
      </thead>
      <tbody>
        <?php if (!$list): ?>
          <tr><td colspan="5" style="text-align:center;color:var(--muted);">Belum ada pengajuan izin/sakit.</td></tr>
        <?php else: foreach ($list as $r): ?>
        <tr>
          <td><strong><?= h($r['nama_lengkap']) ?></strong><br><small style="color:var(--muted);"><?= h($r['jabatan']) ?></small></td>
          <td>
            <span class="badge <?= $r['jenis']==='Sakit'?'badge-blue':'badge-yellow' ?>"><?= h($r['jenis']) ?></span>
            <div style="font-weight:700;margin-top:4px;"><?= tanggal_indo($r['tanggal_mulai']) ?> s/d <?= tanggal_indo($r['tanggal_selesai']) ?></div>
          </td>
          <td>
            <div><?= h($r['alasan']) ?></div>
            <?php if ($r['bukti_file']): ?>
              <?php if (str_ends_with(strtolower($r['bukti_file']), '.pdf')): ?>
                <button type="button" class="btn btn-outline btn-sm" style="margin-top:6px;" onclick="openPdfModal('../<?= h($r['bukti_file']) ?>', 'Bukti <?= h($r['jenis']) ?> - <?= h($r['nama_lengkap']) ?>')"><i class="fa-solid fa-file-pdf"></i> Lihat Bukti PDF</button>
              <?php else: ?>
                <a href="../<?= h($r['bukti_file']) ?>" target="_blank" class="btn btn-outline btn-sm" style="margin-top:6px;"><i class="fa-solid fa-image"></i> Lihat Bukti Foto</a>
              <?php endif; ?>
            <?php endif; ?>
          </td>
          <td>
            <span class="badge <?= $r['status']==='disetujui'?'badge-green':($r['status']==='ditolak'?'badge-red':'badge-yellow') ?>"><?= strtoupper($r['status']) ?></span>
            <?php if ($r['approver_nama']): ?><br><small style="color:var(--muted);">Oleh: <?= h($r['approver_nama']) ?></small><?php endif; ?>
          </td>
          <?php if ($is_approver): ?>
          <td>
            <?php if ($r['status'] === 'pending'): ?>
              <form method="POST" style="display:flex;gap:6px;flex-wrap:wrap;">
                <input type="hidden" name="act" value="keputusan">
                <input type="hidden" name="id" value="<?= $r['id'] ?>">
                <button name="status" value="disetujui" class="btn btn-success btn-sm" onclick="return confirm('Setujui pengajuan? Presensi akan otomatis tertulis Izin/Sakit.')"><i class="fa-solid fa-check"></i> Setujui</button>
                <button name="status" value="ditolak" class="btn btn-danger btn-sm" onclick="return confirm('Tolak pengajuan ini?')"><i class="fa-solid fa-xmark"></i> Tolak</button>
              </form>
            <?php else: ?>
              <span style="font-size:12px;color:var(--muted);">Selesai diproses</span>
            <?php endif; ?>
          </td>
          <?php endif; ?>
        </tr>
        <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
