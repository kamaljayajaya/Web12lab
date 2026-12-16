<h2>Daftar Artikel dari API</h2>
<?php if (Auth::check()): ?>
<form id="form-artikel">
    <input type="hidden" id="artikel-id">
    <label>Judul</label><input type="text" id="judul" maxlength="200" required>
    <label>Isi</label><textarea id="isi" required></textarea>
    <button type="submit">Simpan Artikel</button>
    <button type="reset">Batal</button>
</form>
<?php else: ?>
<p>Login untuk menambah data.</p>
<?php endif; ?>
<p id="pesan-api" aria-live="polite"></p>
<div id="daftar-artikel" aria-live="polite"
     data-api="<?= BASE_URL ?>/api/artikel.php"
     data-csrf="<?= Auth::check() ? Auth::csrf() : '' ?>"
     data-login="<?= Auth::check() ? '1' : '' ?>"
     data-admin="<?= Auth::isAdmin() ? '1' : '' ?>">Data akan dimuat...</div>
<script src="<?= BASE_URL ?>/assets/js/artikel-api.js" defer></script>
