    </main>

    <footer class="app-footer-bar">
      <div><strong>NPSN <?= h($cfg['npsn']) ?></strong> &nbsp;|&nbsp; Operator: <?= h($cfg['nama_operator']) ?> &nbsp;|&nbsp; Zona Waktu WIB</div>
      <div>TA Aktif: <strong><?= h($ta_aktif['nama']) ?> (<?= h($ta_aktif['semester']) ?>)</strong></div>
    </footer>
  </div>
</div>

<?php if ($role === 'ortu'): ?>
<!-- MOBILE WEBVIEW BOTTOM NAVIGATION KHUSUS ORANG TUA -->
<nav class="ortu-bottom-nav no-print">
  <a href="dashboard.php" class="<?= $current_page === 'dashboard.php' ? 'active' : '' ?>"><i class="fa-solid fa-house"></i>Beranda</a>
  <a href="rapor_nilai.php" class="<?= $current_page === 'rapor_nilai.php' ? 'active' : '' ?>"><i class="fa-solid fa-award"></i>Rapor</a>
  <a href="lms_karya.php" class="<?= $current_page === 'lms_karya.php' ? 'active' : '' ?>"><i class="fa-solid fa-images"></i>Karya</a>
  <a href="tabungan.php" class="<?= $current_page === 'tabungan.php' ? 'active' : '' ?>"><i class="fa-solid fa-piggy-bank"></i>Tabungan</a>
  <a href="petunjuk.php" class="<?= $current_page === 'petunjuk.php' ? 'active' : '' ?>"><i class="fa-solid fa-circle-question"></i>Panduan</a>
</nav>
<?php endif; ?>

<!-- GLOBAL PDF READER MODAL -->
<div class="modal-backdrop" id="globalPdfModal">
  <div class="modal-box modal-xl">
    <div class="modal-header">
      <h3 id="globalPdfTitle"><i class="fa-solid fa-file-pdf"></i> Baca Dokumen PDF</h3>
      <div style="display:flex;gap:8px;align-items:center;">
        <a id="globalPdfDownload" href="#" target="_blank" class="btn btn-sm" style="background:rgba(255,255,255,0.2);color:#fff;"><i class="fa-solid fa-up-right-from-square"></i> Tab Baru</a>
        <button class="modal-close" onclick="closeModal('globalPdfModal')">&times;</button>
      </div>
    </div>
    <div class="modal-body" style="padding:0;height:78vh;">
      <iframe id="globalPdfFrame" src="" style="width:100%;height:100%;border:none;"></iframe>
    </div>
  </div>
</div>

<script src="../assets/js/app.js"></script>
</body>
</html>
