<?php
$page_title = 'Data GTK, Role & Jadwal Kerja';
require_once __DIR__ . '/../includes/header.php';
require_roles(['admin']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $act = $_POST['act'] ?? '';
    if ($act === 'simpan') {
        $id = (int)($_POST['id'] ?? 0);
        $hari_arr = $_POST['hari_kerja'] ?? [];
        $hari_csv = implode(',', array_map('intval', $hari_arr));
        $tipe_kerja = $_POST['tipe_kerja'] === 'parttime' ? 'parttime' : 'fulltime';
        if ($tipe_kerja === 'fulltime' && $hari_csv === '') {
            $hari_csv = '1,2,3,4,5';
        }

        if ($id > 0) {
            $sql = "UPDATE users SET nama_lengkap=?, role=?, jabatan=?, no_hp=?, email=?, tipe_kerja=?, hari_kerja=?,
                    jam_masuk_standar=?, jam_pulang_standar=?, gaji_pokok=?, tarif_harian=?, tarif_per_jam=?, tunjangan=?, potongan_terlambat=?, potongan_alpha=?";
            $params = [
                trim($_POST['nama_lengkap']), $_POST['role'], trim($_POST['jabatan']), trim($_POST['no_hp']), trim($_POST['email']),
                $tipe_kerja, $hari_csv, $_POST['jam_masuk_standar'], $_POST['jam_pulang_standar'],
                (float)$_POST['gaji_pokok'], (float)$_POST['tarif_harian'], (float)$_POST['tarif_per_jam'],
                (float)$_POST['tunjangan'], (float)$_POST['potongan_terlambat'], (float)$_POST['potongan_alpha']
            ];
            if (!empty($_POST['password'])) {
                $sql .= ", password=?";
                $params[] = password_hash($_POST['password'], PASSWORD_DEFAULT);
            }
            $sql .= " WHERE id=?";
            $params[] = $id;
            $pdo->prepare($sql)->execute($params);
            flash_set('success', 'Data GTK & jadwal kerja berhasil diperbarui!');
        } else {
            $pass = password_hash($_POST['password'] ?: '123456', PASSWORD_DEFAULT);
            $pdo->prepare("INSERT INTO users (username, password, nama_lengkap, role, jabatan, no_hp, email, tipe_kerja, hari_kerja, jam_masuk_standar, jam_pulang_standar, gaji_pokok, tarif_harian, tarif_per_jam, tunjangan, potongan_terlambat, potongan_alpha)
                VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)")->execute([
                trim($_POST['username']), $pass, trim($_POST['nama_lengkap']), $_POST['role'], trim($_POST['jabatan']),
                trim($_POST['no_hp']), trim($_POST['email']), $tipe_kerja, $hari_csv,
                $_POST['jam_masuk_standar'] ?: '07:30:00', $_POST['jam_pulang_standar'] ?: '13:30:00',
                (float)$_POST['gaji_pokok'], (float)$_POST['tarif_harian'], (float)$_POST['tarif_per_jam'],
                (float)$_POST['tunjangan'], (float)$_POST['potongan_terlambat'], (float)$_POST['potongan_alpha']
            ]);
            flash_set('success', 'Akun GTK baru berhasil ditambahkan!');
        }
    } elseif ($act === 'hapus') {
        $id = (int)$_POST['id'];
        if ($id !== (int)$user['id']) {
            $pdo->prepare("DELETE FROM users WHERE id = ?")->execute([$id]);
            flash_set('success', 'User berhasil dihapus.');
        }
    }
    header('Location: users_gtk.php');
    exit;
}

$edit = null;
if (!empty($_GET['edit'])) {
    $st = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $st->execute([(int)$_GET['edit']]);
    $edit = $st->fetch();
}
$edit_hari = $edit ? explode(',', (string)$edit['hari_kerja']) : ['1','2','3','4','5'];

$users = $pdo->query("SELECT * FROM users ORDER BY FIELD(role,'admin','kepsek','bendahara','walikelas','guru','ortu'), nama_lengkap ASC")->fetchAll();
$hari_names = [1=>'Senin', 2=>'Selasa', 3=>'Rabu', 4=>'Kamis', 5=>'Jumat', 6=>'Sabtu'];
?>
<div class="theme-banner">
  <div>
    <h2><i class="fa-solid fa-chalkboard-user"></i> Manajemen GTK, Role &amp; Jadwal Kerja</h2>
    <p>Bedakan role (Admin, Kepsek, Bendahara, Wali Kelas, Guru, Ortu) serta jadwal Guru Fulltime atau Part-Time (1–2 hari/custom).</p>
  </div>
</div>

<div class="card">
  <h3 class="card-title">
    <span><?= $edit ? 'Edit Akun: ' . h($edit['nama_lengkap']) : 'Tambah GTK / Pengguna Baru' ?></span>
    <?php if ($edit): ?><a href="users_gtk.php" class="btn btn-outline btn-sm">Batal Edit</a><?php endif; ?>
  </h3>
  <form method="POST">
    <input type="hidden" name="act" value="simpan">
    <input type="hidden" name="id" value="<?= (int)($edit['id'] ?? 0) ?>">
    <div class="form-grid">
      <div class="form-group">
        <label>Nama Lengkap &amp; Gelar *</label>
        <input type="text" name="nama_lengkap" required value="<?= h($edit['nama_lengkap'] ?? '') ?>">
      </div>
      <div class="form-group">
        <label>Role / Hak Akses *</label>
        <select name="role" required>
          <?php foreach (['admin'=>'Admin / Operator Sekolah','kepsek'=>'Kepala Sekolah','bendahara'=>'Bendahara','walikelas'=>'Wali Kelas','guru'=>'Guru / GTK','ortu'=>'Orang Tua Siswa'] as $rk=>$rv): ?>
            <option value="<?= $rk ?>" <?= ($edit['role'] ?? '') === $rk ? 'selected' : '' ?>><?= $rv ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group">
        <label>Username Login *</label>
        <input type="text" name="username" required <?= $edit ? 'readonly style="background:#f1f5f9;"' : '' ?> value="<?= h($edit['username'] ?? '') ?>">
      </div>
      <div class="form-group">
        <label>Password <?= $edit ? '(Kosongkan jika tidak diubah)' : '(Default: 123456)' ?></label>
        <input type="password" name="password" placeholder="<?= $edit ? 'Biarkan kosong...' : '123456' ?>">
      </div>
      <div class="form-group">
        <label>Jabatan Struktural</label>
        <input type="text" name="jabatan" value="<?= h($edit['jabatan'] ?? '') ?>" placeholder="Mis: Guru TK A / Guru Tahfidz">
      </div>
      <div class="form-group">
        <label>No. HP / WhatsApp</label>
        <input type="text" name="no_hp" value="<?= h($edit['no_hp'] ?? '') ?>">
      </div>
    </div>

    <div style="background:#F8FAFC;border:1px solid #E2E8F0;border-radius:14px;padding:16px;margin:12px 0;">
      <div style="font-weight:900;margin-bottom:10px;color:var(--primary);"><i class="fa-solid fa-business-time"></i> Pengaturan Tipe &amp; Hari Kerja GTK (Fulltime / Part-Time Custom)</div>
      <div class="form-grid">
        <div class="form-group">
          <label>Tipe Kehadiran Guru</label>
          <select name="tipe_kerja">
            <option value="fulltime" <?= ($edit['tipe_kerja'] ?? '')==='fulltime'?'selected':'' ?>>Fulltime (Hadir Reguler Tiap Hari Kerja)</option>
            <option value="parttime" <?= ($edit['tipe_kerja'] ?? '')==='parttime'?'selected':'' ?>>Part-Time / Custom (Datang 1–2 Hari / Pilihan)</option>
          </select>
        </div>
        <div class="form-group">
          <label>Pilih Hari Wajib Hadir</label>
          <div style="display:flex;flex-wrap:wrap;gap:10px;padding-top:6px;">
            <?php foreach ($hari_names as $num => $hn): ?>
              <label style="display:inline-flex;align-items:center;gap:5px;font-weight:700;cursor:pointer;">
                <input type="checkbox" name="hari_kerja[]" value="<?= $num ?>" style="width:16px;height:16px;" <?= in_array((string)$num, $edit_hari, true) ? 'checked' : '' ?>> <?= $hn ?>
              </label>
            <?php endforeach; ?>
          </div>
        </div>
        <div class="form-group">
          <label>Jam Masuk Standar</label>
          <input type="time" name="jam_masuk_standar" value="<?= h(substr($edit['jam_masuk_standar'] ?? '07:30:00', 0, 5)) ?>">
        </div>
        <div class="form-group">
          <label>Jam Pulang Standar</label>
          <input type="time" name="jam_pulang_standar" value="<?= h(substr($edit['jam_pulang_standar'] ?? '13:30:00', 0, 5)) ?>">
        </div>
      </div>

      <div style="font-weight:900;margin:10px 0;color:#059669;"><i class="fa-solid fa-money-bill-wave"></i> Komponen Konversi Gaji (Hanya Tampil di Admin, Kepsek &amp; Bendahara)</div>
      <div class="grid grid-3">
        <div class="form-group"><label>Gaji Pokok / Bulan (Rp)</label><input type="number" name="gaji_pokok" value="<?= (float)($edit['gaji_pokok'] ?? 1500000) ?>"></div>
        <div class="form-group"><label>Uang Hadir / Hari (Rp)</label><input type="number" name="tarif_harian" value="<?= (float)($edit['tarif_harian'] ?? 50000) ?>"></div>
        <div class="form-group"><label>Tarif per Jam Kerja (Rp)</label><input type="number" name="tarif_per_jam" value="<?= (float)($edit['tarif_per_jam'] ?? 0) ?>"></div>
        <div class="form-group"><label>Tunjangan Jabatan/Transport</label><input type="number" name="tunjangan" value="<?= (float)($edit['tunjangan'] ?? 200000) ?>"></div>
        <div class="form-group"><label>Potongan per Terlambat</label><input type="number" name="potongan_terlambat" value="<?= (float)($edit['potongan_terlambat'] ?? 10000) ?>"></div>
        <div class="form-group"><label>Potongan per Alpha</label><input type="number" name="potongan_alpha" value="<?= (float)($edit['potongan_alpha'] ?? 50000) ?>"></div>
      </div>
    </div>

    <input type="hidden" name="email" value="<?= h($edit['email'] ?? '') ?>">
    <button type="submit" class="btn btn-primary"><i class="fa-solid fa-floppy-disk"></i> Simpan Data Pengguna</button>
  </form>
</div>

<div class="card">
  <h3 class="card-title">Daftar Seluruh Akun GTK &amp; Orang Tua</h3>
  <div class="table-wrap">
    <table>
      <thead>
        <tr><th>Nama Lengkap</th><th>Username</th><th>Role</th><th>Tipe &amp; Hari Kerja</th><th>Jam Kerja</th><th>Aksi</th></tr>
      </thead>
      <tbody>
        <?php foreach ($users as $u): ?>
        <tr>
          <td><strong><?= h($u['nama_lengkap']) ?></strong><br><small style="color:var(--muted);"><?= h($u['jabatan']) ?></small></td>
          <td><code><?= h($u['username']) ?></code></td>
          <td><span class="badge <?= $u['role']==='admin'?'badge-red':($u['role']==='kepsek'?'badge-purple':($u['role']==='bendahara'?'badge-yellow':($u['role']==='ortu'?'badge-gray':'badge-blue'))) ?>"><?= h(role_label($u['role'])) ?></span></td>
          <td>
            <?php if ($u['role'] !== 'ortu'): ?>
              <span class="badge <?= $u['tipe_kerja']==='fulltime'?'badge-green':'badge-yellow' ?>"><?= strtoupper($u['tipe_kerja']) ?></span>
              <div style="font-size:12px;color:var(--muted);margin-top:2px;"><?= h(hari_kerja_label($u['hari_kerja'])) ?></div>
            <?php else: ?>-<?php endif; ?>
          </td>
          <td><?= $u['role'] !== 'ortu' ? substr($u['jam_masuk_standar'],0,5) . ' - ' . substr($u['jam_pulang_standar'],0,5) : '-' ?></td>
          <td>
            <a href="users_gtk.php?edit=<?= $u['id'] ?>" class="btn btn-outline btn-sm"><i class="fa-solid fa-pen"></i></a>
            <?php if ($u['id'] != $user['id']): ?>
            <form method="POST" style="display:inline;" onsubmit="return confirm('Hapus akun ini?')">
              <input type="hidden" name="act" value="hapus">
              <input type="hidden" name="id" value="<?= $u['id'] ?>">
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
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
