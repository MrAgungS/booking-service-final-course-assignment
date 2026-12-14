<?php
/**
 * Halaman Layanan — CRUD daftar layanan dan harganya.
 */
require 'config.php';


/* ==========================================================================
   Proses form (POST): hapus, atau simpan (tambah/ubah). Lalu redirect (pola PRG).
   ========================================================================== */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (isset($_POST['hapus'])) {
        hapus($db, 'layanan', 'id_layanan', (int)$_POST['hapus'], 'layanan.php');
    }

    // id > 0 = ubah data yang ada; 0 = tambah data baru
    $id = (int)($_POST['id'] ?? 0);

    // Urutan sama dengan kolom query: nama_layanan, harga
    $d = [
        trim($_POST['nama_layanan']),
        $_POST['harga'],
    ];

    // Nama wajib diisi; harga harus angka dan tidak negatif
    if ($d[0] === '' || !is_numeric($d[1]) || $d[1] < 0) {
        flash('Nama layanan wajib diisi dan harga harus angka ≥ 0.', 'err');
    } else {
        if ($id) {
            query($db, 'UPDATE layanan SET nama_layanan=?, harga=? WHERE id_layanan=?', [...$d, $id]);
        } else {
            query($db, 'INSERT INTO layanan (nama_layanan, harga) VALUES (?,?)', $d);
        }
        flash('Layanan disimpan.');
    }

    redirect('layanan.php');
}


/* ==========================================================================
   Data untuk tampilan
   ========================================================================== */

// Baris yang sedang diubah (null = mode tambah)
$edit = ambil($db, 'layanan', 'id_layanan');

// Layanan diurutkan berdasarkan nama
$rows = rows($db, 'SELECT * FROM layanan ORDER BY nama_layanan');

// Judul halaman, dipakai oleh partials/header.php
$title = 'Layanan';

// Mulai layout (sidebar + <main>)
require 'partials/header.php';
?>

<?php /* Form tambah/ubah layanan */ ?>
<form method="post" class="f">
  <input type="hidden" name="id" value="<?= e($edit['id_layanan'] ?? '') ?>">

  <label>Nama layanan
    <input name="nama_layanan" maxlength="100" required value="<?= e($edit['nama_layanan'] ?? '') ?>">
  </label>

  <label>Harga (Rp)
    <input name="harga" type="number" min="0" step="1000" required
           value="<?= e(isset($edit) ? (int)$edit['harga'] : '') ?>">
  </label>

  <div class="actions full">
    <button><?= $edit ? 'Simpan perubahan' : 'Tambah layanan' ?></button>
    <?php if ($edit): ?><a href="layanan.php">Batal</a><?php endif; ?>
  </div>
</form>

<?php /* Tabel layanan, atau pesan kosong */ ?>
<?php if (!$rows): ?>
  <p class="empty">Belum ada layanan.</p>
<?php else: ?>
  <table>
    <tr>
      <th>Layanan</th>
      <th class="r">Harga</th>
      <th></th>
    </tr>
    <?php foreach ($rows as $r): ?>
      <tr>
        <td><?= e($r['nama_layanan']) ?></td>
        <td class="r"><?= rupiah($r['harga']) ?></td>
        <td>
          <div class="row-actions">
            <a href="?edit=<?= $r['id_layanan'] ?>">Ubah</a>
            <form method="post" onsubmit="return confirm('Hapus layanan ini?')">
              <button class="link" name="hapus" value="<?= $r['id_layanan'] ?>">Hapus</button>
            </form>
          </div>
        </td>
      </tr>
    <?php endforeach; ?>
  </table>
<?php endif; ?>

<?php require 'partials/footer.php'; ?>
