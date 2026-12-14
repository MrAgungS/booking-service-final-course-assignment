<?php
/**
 * Halaman Kendaraan — CRUD kendaraan milik pelanggan.
 * Satu pelanggan boleh punya banyak kendaraan; plat nomor harus unik.
 */
require 'config.php';


/* ==========================================================================
   Proses form (POST): hapus, atau simpan (tambah/ubah). Lalu redirect (pola PRG).
   ========================================================================== */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (isset($_POST['hapus'])) {
        hapus($db, 'kendaraan', 'id_kendaraan', (int)$_POST['hapus'], 'kendaraan.php');
    }

    // id > 0 = ubah data yang ada; 0 = tambah data baru
    $id = (int)($_POST['id'] ?? 0);

    // Urutan sama dengan kolom query; plat nomor selalu disimpan huruf kapital
    $d = [
        (int)$_POST['id_pelanggan'],
        strtoupper(trim($_POST['plat_nomor'])),
        trim($_POST['merek']),
        trim($_POST['tipe']),
    ];

    // Pemilik dan plat nomor wajib diisi
    if (!$d[0] || $d[1] === '') {
        flash('Pemilik dan plat nomor wajib diisi.', 'err');
    } else {
        try {
            if ($id) {
                query($db, 'UPDATE kendaraan SET id_pelanggan=?, plat_nomor=?, merek=?, tipe=? WHERE id_kendaraan=?', [...$d, $id]);
            } else {
                query($db, 'INSERT INTO kendaraan (id_pelanggan, plat_nomor, merek, tipe) VALUES (?,?,?,?)', $d);
            }
            flash('Kendaraan disimpan.');

        } catch (mysqli_sql_exception $ex) {
            // Kode error MySQL 1062 = duplikat (plat nomor sudah terdaftar)
            flash($ex->getCode() == 1062 ? 'Plat nomor sudah terdaftar.' : 'Gagal menyimpan data.', 'err');
        }
    }

    redirect('kendaraan.php');
}


/* ==========================================================================
   Data untuk tampilan
   ========================================================================== */

// Baris yang sedang diubah (null = mode tambah)
$edit = ambil($db, 'kendaraan', 'id_kendaraan');

// Dropdown pemilik, diurutkan berdasarkan nama
$pel = rows($db, 'SELECT id_pelanggan, nama FROM pelanggan ORDER BY nama');

// Kendaraan terbaru tampil paling atas, digabung dengan nama pemilik
$rows = rows($db,
    'SELECT k.*, p.nama
     FROM kendaraan k
     JOIN pelanggan p USING(id_pelanggan)
     ORDER BY k.id_kendaraan DESC'
);

// Judul halaman, dipakai oleh partials/header.php
$title = 'Kendaraan';

// Mulai layout (sidebar + <main>)
require 'partials/header.php';
?>

<?php /* Form tambah/ubah kendaraan */ ?>
<form method="post" class="f">
  <input type="hidden" name="id" value="<?= e($edit['id_kendaraan'] ?? '') ?>">

  <label>Pemilik
    <select name="id_pelanggan" required>
      <option value="">Pilih pelanggan</option>
      <?php foreach ($pel as $p): ?>
        <option value="<?= $p['id_pelanggan'] ?>"
                <?= ($edit['id_pelanggan'] ?? 0) == $p['id_pelanggan'] ? 'selected' : '' ?>>
          <?= e($p['nama']) ?>
        </option>
      <?php endforeach; ?>
    </select>
  </label>

  <label>Plat nomor
    <input name="plat_nomor" maxlength="15" required value="<?= e($edit['plat_nomor'] ?? '') ?>">
  </label>

  <label>Merek
    <input name="merek" maxlength="50" value="<?= e($edit['merek'] ?? '') ?>">
  </label>

  <label>Tipe
    <input name="tipe" maxlength="50" value="<?= e($edit['tipe'] ?? '') ?>">
  </label>

  <div class="actions full">
    <button><?= $edit ? 'Simpan perubahan' : 'Tambah kendaraan' ?></button>
    <?php if ($edit): ?><a href="kendaraan.php">Batal</a><?php endif; ?>
  </div>
</form>

<?php /* Tabel kendaraan, atau pesan kosong */ ?>
<?php if (!$rows): ?>
  <p class="empty">Belum ada kendaraan<?= $pel ? '' : ' — tambahkan pelanggan terlebih dulu' ?>.</p>
<?php else: ?>
  <table>
    <tr>
      <th>Plat</th>
      <th>Merek / tipe</th>
      <th>Pemilik</th>
      <th></th>
    </tr>
    <?php foreach ($rows as $r): ?>
      <tr>
        <td><span class="plat"><?= e($r['plat_nomor']) ?></span></td>
        <td><?= e(trim($r['merek'] . ' ' . $r['tipe'])) ?></td>
        <td><?= e($r['nama']) ?></td>
        <td>
          <div class="row-actions">
            <a href="?edit=<?= $r['id_kendaraan'] ?>">Ubah</a>
            <form method="post" onsubmit="return confirm('Hapus kendaraan ini?')">
              <button class="link" name="hapus" value="<?= $r['id_kendaraan'] ?>">Hapus</button>
            </form>
          </div>
        </td>
      </tr>
    <?php endforeach; ?>
  </table>
<?php endif; ?>

<?php require 'partials/footer.php'; ?>
