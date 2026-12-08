<?php
$page_title = 'Tabungan Siswa';
require_once __DIR__ . '/../includes/header.php';
require_roles(['admin', 'kepsek', 'bendahara', 'ortu']);

$can_input = has_role(['admin', 'bendahara']);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $can_input) {
    $act = $_POST['act'] ?? '';
    if ($act === 'transaksi') {
        $sid = (int)$_POST['siswa_id'];
        $jenis = $_POST['jenis'] === 'tarik' ? 'tarik' : 'setor';
        $nom = (float)$_POST['nominal'];
        if ($nom > 0) {
            if ($jenis === 'tarik') {
                $stC = $pdo->prepare("SELECT COALESCE(SUM(CASE WHEN jenis='setor' THEN nominal ELSE -nominal END),0) FROM tabungan_siswa WHERE siswa_id=?");
                $stC->execute([$sid]);
                $saldo_now = (float)$stC->fetchColumn();
                if ($nom > $saldo_now) {
                    flash_set('danger', 'Nominal penarikan melebihi saldo tabungan siswa saat ini (' . format_rp($saldo_now, (int)$cfg['prefix_rp']) . ')!');
                    header('Location: tabungan.php');
                    exit;
                }
            }
            $pdo->prepare("INSERT INTO tabungan_siswa (siswa_id, tanggal, jenis, nominal, keterangan, input_by) VALUES (?,?,?,?,?,?)")
                ->execute([$sid, $_POST['tanggal'] ?: date('Y-m-d'), $jenis, $nom, trim($_POST['keterangan']), $user['id']]);
            flash_set('success', 'Transaksi tabungan (' . strtoupper($jenis) . ' ' . format_rp($nom, (int)$cfg['prefix_rp']) . ') berhasil dicatat!');
        }
    } elseif ($act === 'hapus') {
        $pdo->prepare("DELETE FROM tabungan_siswa WHERE id=?")->execute([(int)$_POST['id']]);
        flash_set('success', 'Transaksi tabungan dihapus.');
    }
    header('Location: tabungan.php');
    exit;
}

if ($role === 'ortu') {
    $stS = $pdo->prepare("SELECT s.id, s.nis, s.nama_siswa, k.nama_kelas,
        COALESCE(SUM(CASE WHEN t.jenis='setor' THEN t.nominal ELSE -t.nominal END),0) AS saldo
        FROM siswa s LEFT JOIN kelas k ON k.id=s.kelas_id LEFT JOIN tabungan_siswa t ON t.siswa_id=s.id
        WHERE s.ortu_user_id = ? GROUP BY s.id");
    $stS->execute([$user['id']]);
    $saldo_list = $stS->fetchAll();

    $stTr = $pdo->prepare("SELECT t.*, s.nama_siswa, u.nama_lengkap AS petugas FROM tabungan_siswa t
        JOIN siswa s ON s.id=t.siswa_id LEFT JOIN users u ON u.id=t.input_by
        WHERE s.ortu_user_id = ? ORDER BY t.tanggal DESC, t.id DESC");
    $stTr->execute([$user['id']]);
    $transaksi = $stTr->fetchAll();
} else {
    $saldo_list = $pdo->query("SELECT s.id, s.nis, s.nama_siswa, k.nama_kelas,
        COALESCE(SUM(CASE WHEN t.jenis='setor' THEN t.nominal ELSE -t.nominal END),0) AS saldo
        FROM siswa s LEFT JOIN kelas k ON k.id=s.kelas_id LEFT JOIN tabungan_siswa t ON t.siswa_id=s.id
        WHERE s.status='aktif' GROUP BY s.id ORDER BY k.tingkat, s.nama_siswa")->fetchAll();
    $transaksi = $pdo->query("SELECT t.*, s.nama_siswa, k.nama_kelas, u.nama_lengkap AS petugas FROM tabungan_siswa t
        JOIN siswa s ON s.id=t.siswa_id LEFT JOIN kelas k ON k.id=s.kelas_id LEFT JOIN users u ON u.id=t.input_by
        ORDER BY t.tanggal DESC, t.id DESC LIMIT 60")->fetchAll();
}
$total_kas = array_sum(array_column($saldo_list, 'saldo'));
?>
<div class="theme-banner">
  <div>
    <h2><i class="fa-solid fa-piggy-bank"></i> Tabungan Siswa PAUD</h2>
    <p><?= $role === 'ortu' ? 'Pantau saldo & riwayat menabung ananda secara transparan setiap saat.' : 'Input setoran & penarikan tabungan oleh Bendahara; Orang Tua dapat langsung memantau saldo anaknya.' ?></p>
  </div>
  <div class="banner-meta">
    <span><?= $role === 'ortu' ? 'Total Saldo Ananda' : 'Total Kas Tabungan Sekolah' ?></span>
    <strong style="font-size:22px;"><?= format_rp($total_kas, (int)$cfg['prefix_rp']) ?></strong>
  </div>
</div>

<?php if ($can_input): ?>
<div class="card">
  <h3 class="card-title"><i class="fa-solid fa-coins"></i> Input Transaksi Tabungan (Khusus Bendahara / Admin)</h3>
  <form method="POST">
    <input type="hidden" name="act" value="transaksi">
    <div class="grid grid-4">
      <div class="form-group">
        <label>Pilih Siswa *</label>
        <select name="siswa_id" required>
          <?php foreach ($saldo_list as $s): ?>
            <option value="<?= $s['id'] ?>"><?= h($s['nama_siswa']) ?> (Saldo: <?= format_rp($s['saldo'], (int)$cfg['prefix_rp']) ?>)</option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group">
        <label>Jenis Transaksi *</label>
        <select name="jenis">
          <option value="setor">Setor Tabungan (+)</option>
          <option value="tarik">Penarikan Tabungan (-)</option>
        </select>
      </div>
      <div class="form-group"><label>Nominal (Rp) *</label><input type="number" name="nominal" min="500" step="500" required placeholder="25000"></div>
      <div class="form-group"><label>Tanggal</label><input type="date" name="tanggal" value="<?= date('Y-m-d') ?>"></div>
    </div>
    <div class="form-group"><label>Keterangan</label><input type="text" name="keterangan" placeholder="Misal: Setoran tabungan mingguan / beli perlengkapan"></div>
    <button type="submit" class="btn btn-primary"><i class="fa-solid fa-check"></i> Simpan Transaksi Tabungan</button>
  </form>
</div>
<?php endif; ?>

<div class="grid grid-2">
  <div class="card">
    <h3 class="card-title">Saldo Tabungan per Siswa</h3>
    <div class="table-wrap">
      <table>
        <thead><tr><th>Siswa</th><th>Kelas</th><th>Saldo Akhir</th></tr></thead>
        <tbody>
          <?php foreach ($saldo_list as $s): ?>
          <tr>
            <td><strong><?= h($s['nama_siswa']) ?></strong><br><small style="color:var(--muted);">NIS: <?= h($s['nis']) ?></small></td>
            <td><?= h($s['nama_kelas']) ?></td>
            <td><strong style="color:#059669;font-size:15px;"><?= format_rp($s['saldo'], (int)$cfg['prefix_rp']) ?></strong></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>

  <div class="card">
    <h3 class="card-title">Riwayat Mutasi Tabungan Terbaru</h3>
    <div class="table-wrap">
      <table>
        <thead><tr><th>Tanggal</th><th>Siswa</th><th>Jenis &amp; Nominal</th><th>Petugas</th><?= $can_input ? '<th></th>' : '' ?></tr></thead>
        <tbody>
          <?php if (!$transaksi): ?>
            <tr><td colspan="5" style="text-align:center;color:var(--muted);">Belum ada riwayat transaksi.</td></tr>
          <?php else: foreach ($transaksi as $t): ?>
          <tr>
            <td><?= tanggal_indo($t['tanggal']) ?></td>
            <td><strong><?= h($t['nama_siswa']) ?></strong><br><small style="color:var(--muted);"><?= h($t['keterangan']) ?></small></td>
            <td>
              <span class="badge <?= $t['jenis']==='setor'?'badge-green':'badge-red' ?>">
                <?= $t['jenis']==='setor' ? '+' : '-' ?> <?= format_rp($t['nominal'], (int)$cfg['prefix_rp']) ?>
              </span>
            </td>
            <td><small><?= h($t['petugas'] ?: '-') ?></small></td>
            <?php if ($can_input): ?>
            <td>
              <form method="POST" onsubmit="return confirm('Hapus transaksi ini?')">
                <input type="hidden" name="act" value="hapus"><input type="hidden" name="id" value="<?= $t['id'] ?>">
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
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
