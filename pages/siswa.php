<?php
$page_title = 'Data Siswa & Import Massal Excel';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../config/xlsx_parser.php';
require_roles(['admin', 'kepsek', 'walikelas', 'guru']);

$kelas_list = $pdo->query("SELECT * FROM kelas ORDER BY tingkat ASC, nama_kelas ASC")->fetchAll();
$kelas_by_name = [];
foreach ($kelas_list as $k) $kelas_by_name[strtolower(trim($k['nama_kelas']))] = $k['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && has_role(['admin', 'walikelas'])) {
    $act = $_POST['act'] ?? '';

    if ($act === 'simpan') {
        $id = (int)($_POST['id'] ?? 0);
        $nis = trim($_POST['nis']);
        $nama = trim($_POST['nama_siswa']);
        $kelas_id = !empty($_POST['kelas_id']) ? (int)$_POST['kelas_id'] : null;

        if ($id > 0) {
            $pdo->prepare("UPDATE siswa SET nis=?, nisn=?, nama_siswa=?, jenis_kelamin=?, tempat_lahir=?, tanggal_lahir=?, kelas_id=?, nama_ayah=?, nama_ibu=?, no_hp_ortu=?, alamat=? WHERE id=?")
                ->execute([$nis, trim($_POST['nisn']), $nama, $_POST['jenis_kelamin'], trim($_POST['tempat_lahir']), $_POST['tanggal_lahir'] ?: null, $kelas_id, trim($_POST['nama_ayah']), trim($_POST['nama_ibu']), trim($_POST['no_hp_ortu']), trim($_POST['alamat']), $id]);
            flash_set('success', 'Data siswa berhasil diperbarui.');
        } else {
            // Auto buat akun orang tua jika dicentang
            $ortu_uid = null;
            if (!empty($_POST['buat_akun_ortu'])) {
                $uname = trim($_POST['username_ortu']) ?: ('ortu_' . preg_replace('/[^a-zA-Z0-9]/', '', $nis));
                $chk = $pdo->prepare("SELECT id FROM users WHERE username = ?");
                $chk->execute([$uname]);
                $existing = $chk->fetchColumn();
                if ($existing) {
                    $ortu_uid = (int)$existing;
                } else {
                    $pdo->prepare("INSERT INTO users (username, password, nama_lengkap, role, jabatan, no_hp) VALUES (?,?,?,'ortu','Orang Tua Siswa',?)")
                        ->execute([$uname, password_hash('123456', PASSWORD_DEFAULT), 'Ortu ' . $nama, trim($_POST['no_hp_ortu'])]);
                    $ortu_uid = (int)$pdo->lastInsertId();
                }
            }
            $pdo->prepare("INSERT INTO siswa (nis, nisn, nama_siswa, jenis_kelamin, tempat_lahir, tanggal_lahir, kelas_id, nama_ayah, nama_ibu, no_hp_ortu, alamat, ortu_user_id, tahun_masuk)
                VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)")
                ->execute([$nis, trim($_POST['nisn']), $nama, $_POST['jenis_kelamin'], trim($_POST['tempat_lahir']), $_POST['tanggal_lahir'] ?: null, $kelas_id, trim($_POST['nama_ayah']), trim($_POST['nama_ibu']), trim($_POST['no_hp_ortu']), trim($_POST['alamat']), $ortu_uid, (int)date('Y')]);
            flash_set('success', 'Siswa baru berhasil ditambahkan' . ($ortu_uid ? ' beserta akun Orang Tua (pass: 123456).' : '.'));
        }
        header('Location: siswa.php');
        exit;
    }

    if ($act === 'import_excel') {
        if (!empty($_FILES['file_excel']['tmp_name']) && $_FILES['file_excel']['error'] === UPLOAD_ERR_OK) {
            $ext = strtolower(pathinfo($_FILES['file_excel']['name'], PATHINFO_EXTENSION));
            try {
                $rows = parse_spreadsheet_rows($_FILES['file_excel']['tmp_name'], $ext);
                $inserted = 0; $updated = 0; $skipped = 0;
                foreach ($rows as $idx => $r) {
                    if ($idx === 0) continue; // Header row
                    $nis = trim((string)($r[0] ?? ''));
                    $nama = trim((string)($r[2] ?? ''));
                    if ($nis === '' || $nama === '') { $skipped++; continue; }

                    $nisn = trim((string)($r[1] ?? ''));
                    $jk = strtoupper(trim((string)($r[3] ?? 'L'))) === 'P' ? 'P' : 'L';
                    $tmp_lhr = trim((string)($r[4] ?? ''));
                    $tgl_lhr = normalize_excel_date($r[5] ?? '');
                    $nama_kelas = trim((string)($r[6] ?? ''));
                    $ayah = trim((string)($r[7] ?? ''));
                    $ibu = trim((string)($r[8] ?? ''));
                    $hp = trim((string)($r[9] ?? ''));
                    $alamat = trim((string)($r[10] ?? ''));
                    $u_ortu = trim((string)($r[11] ?? ''));
                    $p_ortu = trim((string)($r[12] ?? '')) ?: '123456';

                    // Cari atau buat kelas otomatis
                    $kelas_id = null;
                    if ($nama_kelas !== '') {
                        $kkey = strtolower($nama_kelas);
                        if (isset($kelas_by_name[$kkey])) {
                            $kelas_id = $kelas_by_name[$kkey];
                        } else {
                            $tingkat = (stripos($nama_kelas, 'TK B') !== false) ? 3 : ((stripos($nama_kelas, 'TK A') !== false) ? 2 : 1);
                            $pdo->prepare("INSERT INTO kelas (nama_kelas, tingkat, tahun_ajaran_id) VALUES (?,?,?)")->execute([$nama_kelas, $tingkat, $ta_aktif['id']]);
                            $kelas_id = (int)$pdo->lastInsertId();
                            $kelas_by_name[$kkey] = $kelas_id;
                        }
                    }

                    // Buat/ambil akun Ortu
                    $uname = $u_ortu ?: ('ortu_' . preg_replace('/[^a-zA-Z0-9]/', '', $nis));
                    $stU = $pdo->prepare("SELECT id FROM users WHERE username = ?");
                    $stU->execute([$uname]);
                    $ortu_uid = $stU->fetchColumn();
                    if (!$ortu_uid) {
                        $pdo->prepare("INSERT INTO users (username, password, nama_lengkap, role, jabatan, no_hp) VALUES (?,?,?,'ortu','Orang Tua Siswa',?)")
                            ->execute([$uname, password_hash($p_ortu, PASSWORD_DEFAULT), ($ayah ?: $ibu ?: 'Ortu ' . $nama), $hp]);
                        $ortu_uid = (int)$pdo->lastInsertId();
                    }

                    // Cek NIS sudah ada atau belum
                    $stS = $pdo->prepare("SELECT id FROM siswa WHERE nis = ?");
                    $stS->execute([$nis]);
                    $exist_id = $stS->fetchColumn();
                    if ($exist_id) {
                        $pdo->prepare("UPDATE siswa SET nisn=?, nama_siswa=?, jenis_kelamin=?, tempat_lahir=?, tanggal_lahir=?, kelas_id=?, nama_ayah=?, nama_ibu=?, no_hp_ortu=?, alamat=?, ortu_user_id=? WHERE id=?")
                            ->execute([$nisn, $nama, $jk, $tmp_lhr, $tgl_lhr, $kelas_id, $ayah, $ibu, $hp, $alamat, $ortu_uid, $exist_id]);
                        $updated++;
                    } else {
                        $pdo->prepare("INSERT INTO siswa (nis, nisn, nama_siswa, jenis_kelamin, tempat_lahir, tanggal_lahir, kelas_id, nama_ayah, nama_ibu, no_hp_ortu, alamat, ortu_user_id, tahun_masuk) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)")
                            ->execute([$nis, $nisn, $nama, $jk, $tmp_lhr, $tgl_lhr, $kelas_id, $ayah, $ibu, $hp, $alamat, $ortu_uid, (int)date('Y')]);
                        $inserted++;
                    }
                }
                flash_set('success', "Import Massal Selesai! Berhasil tambah: {$inserted} siswa, update: {$updated} siswa, dilewati: {$skipped} baris. Akun Orang Tua otomatis dibuatkan.");
            } catch (Throwable $e) {
                flash_set('danger', 'Gagal import: ' . $e->getMessage());
            }
        } else {
            flash_set('danger', 'Pilih file Excel (.xlsx) atau CSV (.csv) terlebih dahulu.');
        }
        header('Location: siswa.php');
        exit;
    }

    if ($act === 'hapus') {
        $pdo->prepare("DELETE FROM siswa WHERE id = ?")->execute([(int)$_POST['id']]);
        flash_set('success', 'Data siswa dihapus.');
        header('Location: siswa.php');
        exit;
    }
}

$filter_kelas = (int)($_GET['kelas_id'] ?? 0);
$filter_status = $_GET['status'] ?? 'aktif';
$q = trim($_GET['q'] ?? '');

$sql = "SELECT s.*, k.nama_kelas, u.username AS ortu_username FROM siswa s
        LEFT JOIN kelas k ON k.id = s.kelas_id
        LEFT JOIN users u ON u.id = s.ortu_user_id WHERE 1=1";
$params = [];
if ($filter_status !== 'all') { $sql .= " AND s.status = ?"; $params[] = $filter_status; }
if ($filter_kelas > 0) { $sql .= " AND s.kelas_id = ?"; $params[] = $filter_kelas; }
if ($q !== '') { $sql .= " AND (s.nama_siswa LIKE ? OR s.nis LIKE ?)"; $params[] = "%$q%"; $params[] = "%$q%"; }
$sql .= " ORDER BY k.tingkat ASC, s.nama_siswa ASC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$siswa_list = $stmt->fetchAll();

$edit = null;
if (!empty($_GET['edit'])) {
    $se = $pdo->prepare("SELECT * FROM siswa WHERE id = ?");
    $se->execute([(int)$_GET['edit']]);
    $edit = $se->fetch();
}
?>
<div class="theme-banner">
  <div>
    <h2><i class="fa-solid fa-children"></i> Data <?= h($cfg['alias_siswa']) ?> &amp; Import Massal Excel</h2>
    <p>Kelola ratusan data siswa PAUD dengan mudah menggunakan Template Excel (.xlsx / .csv) siap upload.</p>
  </div>
  <div>
    <?php if (has_role(['admin','walikelas'])): ?>
    <button class="btn" style="background:#fff;color:var(--primary);" onclick="openModal('modalImport')"><i class="fa-solid fa-file-excel"></i> Import Massal Excel</button>
    <?php endif; ?>
  </div>
</div>

<?php if (has_role(['admin','walikelas'])): ?>
<div class="card">
  <h3 class="card-title">
    <span><?= $edit ? 'Edit Siswa: ' . h($edit['nama_siswa']) : 'Tambah Siswa Satuan' ?></span>
    <div style="display:flex;gap:8px;flex-wrap:wrap;">
      <a href="../template_import_siswa.xlsx" download class="btn btn-success btn-sm"><i class="fa-solid fa-download"></i> Download Template Excel (.xlsx)</a>
      <a href="../template_import_siswa.csv" download class="btn btn-outline btn-sm"><i class="fa-solid fa-file-csv"></i> Template CSV</a>
      <?php if ($edit): ?><a href="siswa.php" class="btn btn-outline btn-sm">Batal Edit</a><?php endif; ?>
    </div>
  </h3>
  <form method="POST">
    <input type="hidden" name="act" value="simpan">
    <input type="hidden" name="id" value="<?= (int)($edit['id'] ?? 0) ?>">
    <div class="grid grid-3">
      <div class="form-group"><label>NIS *</label><input type="text" name="nis" required value="<?= h($edit['nis'] ?? '') ?>" placeholder="2026006"></div>
      <div class="form-group"><label>NISN</label><input type="text" name="nisn" value="<?= h($edit['nisn'] ?? '') ?>"></div>
      <div class="form-group"><label>Nama Lengkap Siswa *</label><input type="text" name="nama_siswa" required value="<?= h($edit['nama_siswa'] ?? '') ?>"></div>
      <div class="form-group">
        <label>Jenis Kelamin</label>
        <select name="jenis_kelamin">
          <option value="L" <?= ($edit['jenis_kelamin'] ?? '')==='L'?'selected':'' ?>>Laki-laki (L)</option>
          <option value="P" <?= ($edit['jenis_kelamin'] ?? '')==='P'?'selected':'' ?>>Perempuan (P)</option>
        </select>
      </div>
      <div class="form-group"><label>Tempat Lahir</label><input type="text" name="tempat_lahir" value="<?= h($edit['tempat_lahir'] ?? '') ?>"></div>
      <div class="form-group"><label>Tanggal Lahir</label><input type="date" name="tanggal_lahir" value="<?= h($edit['tanggal_lahir'] ?? '') ?>"></div>
      <div class="form-group">
        <label>Kelas / Rombel</label>
        <select name="kelas_id">
          <option value="">-- Pilih Kelas --</option>
          <?php foreach ($kelas_list as $k): ?>
            <option value="<?= $k['id'] ?>" <?= ($edit['kelas_id'] ?? 0) == $k['id'] ? 'selected' : '' ?>><?= h($k['nama_kelas']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group"><label>Nama Ayah</label><input type="text" name="nama_ayah" value="<?= h($edit['nama_ayah'] ?? '') ?>"></div>
      <div class="form-group"><label>Nama Ibu</label><input type="text" name="nama_ibu" value="<?= h($edit['nama_ibu'] ?? '') ?>"></div>
      <div class="form-group"><label>No. HP / WA Orang Tua</label><input type="text" name="no_hp_ortu" value="<?= h($edit['no_hp_ortu'] ?? '') ?>"></div>
      <div class="form-group" style="grid-column: span 2;"><label>Alamat Rumah</label><input type="text" name="alamat" value="<?= h($edit['alamat'] ?? '') ?>"></div>
    </div>
    <?php if (!$edit): ?>
    <div style="display:flex;align-items:center;gap:14px;flex-wrap:wrap;margin-bottom:14px;background:#F8FAFC;padding:10px 14px;border-radius:12px;">
      <label style="display:flex;align-items:center;gap:6px;font-weight:800;cursor:pointer;">
        <input type="checkbox" name="buat_akun_ortu" value="1" checked style="width:18px;height:18px;"> Otomatis buatkan akun login Orang Tua (WebView)
      </label>
      <input type="text" name="username_ortu" placeholder="Username ortu (kosongkan = ortu_NIS)" style="max-width:260px;">
    </div>
    <?php endif; ?>
    <button type="submit" class="btn btn-primary"><i class="fa-solid fa-floppy-disk"></i> Simpan Data Siswa</button>
  </form>
</div>
<?php endif; ?>

<div class="card">
  <form method="GET" style="display:flex;gap:10px;flex-wrap:wrap;margin-bottom:16px;align-items:center;">
    <input type="text" name="q" value="<?= h($q) ?>" placeholder="Cari nama / NIS siswa..." style="max-width:240px;">
    <select name="kelas_id" style="max-width:200px;">
      <option value="0">Semua Kelas</option>
      <?php foreach ($kelas_list as $k): ?>
        <option value="<?= $k['id'] ?>" <?= $filter_kelas == $k['id'] ? 'selected' : '' ?>><?= h($k['nama_kelas']) ?></option>
      <?php endforeach; ?>
    </select>
    <select name="status" style="max-width:170px;">
      <option value="aktif" <?= $filter_status==='aktif'?'selected':'' ?>>Siswa Aktif</option>
      <option value="lulus" <?= $filter_status==='lulus'?'selected':'' ?>>Alumni / Lulus</option>
      <option value="mutasi_keluar" <?= $filter_status==='mutasi_keluar'?'selected':'' ?>>Mutasi Keluar</option>
      <option value="all" <?= $filter_status==='all'?'selected':'' ?>>Semua Status</option>
    </select>
    <button class="btn btn-primary btn-sm"><i class="fa-solid fa-filter"></i> Filter</button>
    <span style="margin-left:auto;font-weight:800;color:var(--muted);">Total: <?= count($siswa_list) ?> siswa</span>
  </form>

  <div class="table-wrap">
    <table>
      <thead>
        <tr><th>No</th><th>NIS / NISN</th><th>Nama Siswa</th><th>L/P</th><th>Kelas</th><th>Orang Tua &amp; Akun WebView</th><th>Status</th><th>Aksi</th></tr>
      </thead>
      <tbody>
        <?php foreach ($siswa_list as $i => $s): ?>
        <tr>
          <td><?= $i+1 ?></td>
          <td><strong><?= h($s['nis']) ?></strong><br><small style="color:var(--muted);"><?= h($s['nisn'] ?: '-') ?></small></td>
          <td><strong><?= h($s['nama_siswa']) ?></strong><br><small style="color:var(--muted);"><?= h($s['tempat_lahir']) ?>, <?= tanggal_indo((string)$s['tanggal_lahir']) ?></small></td>
          <td><span class="badge <?= $s['jenis_kelamin']==='L'?'badge-blue':'badge-red' ?>"><?= h($s['jenis_kelamin']) ?></span></td>
          <td><span class="badge badge-purple"><?= h($s['nama_kelas'] ?? 'Belum ada') ?></span></td>
          <td>
            <?= h($s['nama_ayah'] ?: $s['nama_ibu'] ?: '-') ?> (<?= h($s['no_hp_ortu'] ?: '-') ?>)
            <?php if ($s['ortu_username']): ?><br><small style="color:#059669;"><i class="fa-solid fa-mobile-screen"></i> Login: <code><?= h($s['ortu_username']) ?></code></small><?php endif; ?>
          </td>
          <td><span class="badge <?= $s['status']==='aktif'?'badge-green':($s['status']==='lulus'?'badge-blue':'badge-gray') ?>"><?= ucfirst(str_replace('_',' ',$s['status'])) ?></span></td>
          <td style="white-space:nowrap;">
            <?php if (has_role(['admin','walikelas'])): ?>
            <a href="siswa.php?edit=<?= $s['id'] ?>" class="btn btn-outline btn-sm"><i class="fa-solid fa-pen"></i></a>
            <form method="POST" style="display:inline;" onsubmit="return confirm('Hapus data siswa ini?')">
              <input type="hidden" name="act" value="hapus">
              <input type="hidden" name="id" value="<?= $s['id'] ?>">
              <button class="btn btn-danger btn-sm"><i class="fa-solid fa-trash"></i></button>
            </form>
            <?php endif; ?>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- MODAL IMPORT EXCEL -->
<div class="modal-backdrop" id="modalImport">
  <div class="modal-box">
    <div class="modal-header">
      <h3><i class="fa-solid fa-file-excel"></i> Import Massal Data Siswa (Excel .xlsx / .csv)</h3>
      <button class="modal-close" onclick="closeModal('modalImport')">&times;</button>
    </div>
    <div class="modal-body">
      <div class="alert alert-info">
        <i class="fa-solid fa-circle-info"></i>
        <span>Cocok untuk menginput puluhan hingga ratusan siswa sekaligus! Sistem otomatis membuatkan kelas &amp; akun Orang Tua.</span>
      </div>
      <p style="font-weight:800;margin-bottom:8px;">Langkah 1: Unduh Template Resmi</p>
      <div style="display:flex;gap:10px;margin-bottom:18px;">
        <a href="../template_import_siswa.xlsx" download class="btn btn-success"><i class="fa-solid fa-file-excel"></i> Download Template_Siswa.xlsx</a>
        <a href="../template_import_siswa.csv" download class="btn btn-outline"><i class="fa-solid fa-file-csv"></i> Download Template CSV</a>
      </div>
      <form method="POST" enctype="multipart/form-data">
        <input type="hidden" name="act" value="import_excel">
        <div class="form-group">
          <label>Langkah 2: Upload File Excel (.xlsx) atau CSV (.csv) yang Sudah Diisi</label>
          <input type="file" name="file_excel" accept=".xlsx,.csv" required>
        </div>
        <button type="submit" class="btn btn-primary" style="width:100%;padding:12px;"><i class="fa-solid fa-cloud-arrow-up"></i> Proses Import Data Siswa Sekarang</button>
      </form>
    </div>
  </div>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
