<?php
/**
 * config.php — konfigurasi aplikasi dan fungsi bantu (dipakai semua halaman).
 * Sesuaikan kredensial database dengan XAMPP/Laragon kamu.
 */

// Dibutuhkan untuk pesan flash antar-halaman
session_start();

// Error SQL dilempar sebagai exception
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$db = new mysqli('localhost', 'root', '', 'booking_service');
$db->set_charset('utf8mb4');


/* ==========================================================================
   Konstanta
   ========================================================================== */

/** Daftar status booking yang valid, berurutan dari awal sampai akhir proses. */
const STATUS = ['pending', 'dikonfirmasi', 'dikerjakan', 'selesai', 'dibatalkan'];

/** Metode pembayaran yang diterima. Saat ini hanya tunai. */
const METODE = ['tunai'];


/* ==========================================================================
   Fungsi database
   ========================================================================== */

/**
 * Menjalankan prepared statement.
 * Tipe parameter ditebak otomatis (int => 'i', lainnya => 's').
 *
 * @param mysqli $db  Koneksi database.
 * @param string $sql Query dengan placeholder `?`.
 * @param array  $p   Nilai untuk placeholder, sesuai urutan.
 * @return mysqli_stmt Statement yang sudah dieksekusi.
 */
function query($db, $sql, $p = []) {
    $st = $db->prepare($sql);

    if ($p) {
        $types = '';
        foreach ($p as $v) {
            $types .= is_int($v) ? 'i' : 's';
        }
        $st->bind_param($types, ...$p);
    }

    $st->execute();
    return $st;
}

/** Mengambil semua baris hasil query sebagai array asosiatif. */
function rows($db, $sql, $p = []) {
    return query($db, $sql, $p)->get_result()->fetch_all(MYSQLI_ASSOC);
}

/** Mengambil satu baris pertama hasil query, atau null jika kosong. */
function row($db, $sql, $p = []) {
    return rows($db, $sql, $p)[0] ?? null;
}

/** Mengambil satu nilai (kolom pertama baris pertama), atau null jika kosong. Cocok untuk COUNT/SUM. */
function val($db, $sql, $p = []) {
    $r = row($db, $sql, $p);
    return $r ? array_values($r)[0] : null;
}


/* ==========================================================================
   Fungsi tampilan & navigasi
   ========================================================================== */

/** Escape HTML (anti-XSS). Bungkus semua data yang ditampilkan ke halaman. */
function e($s) {
    return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
}

/** Format angka ke rupiah, mis. 150000 => "Rp 150.000". */
function rupiah($n) {
    return 'Rp ' . number_format((float)$n, 0, ',', '.');
}

/** Pindah ke URL lain lalu hentikan skrip. */
function redirect($u) {
    header("Location: $u");
    exit;
}

/**
 * Pesan flash sekali tampil.
 * - Dengan argumen: menyimpan pesan ke session. $type 'ok' (sukses) atau 'err' (gagal).
 * - Tanpa argumen: mengambil pesan lalu menghapusnya; null jika tidak ada.
 *
 * @return array|null [pesan, tipe] saat mode baca.
 */
function flash($msg = null, $type = 'ok') {
    if ($msg !== null) {
        $_SESSION['flash'] = [$msg, $type];
        return;
    }

    $f = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $f;
}


/* ==========================================================================
   Fungsi bantu CRUD
   ========================================================================== */

/**
 * Menghapus satu baris, lalu kembali ke halaman asal.
 * Gagal (dengan pesan error) bila baris masih dipakai tabel lain (FK RESTRICT).
 *
 * Catatan: $table dan $pk disisipkan langsung ke SQL — isi hanya dengan
 * konstanta dari kode, jangan dari input pengguna.
 *
 * @param string $table Nama tabel.
 * @param string $pk    Nama kolom primary key.
 * @param int    $id    Nilai primary key yang dihapus.
 * @param string $back  URL tujuan setelah selesai.
 */
function hapus($db, $table, $pk, $id, $back) {
    try {
        query($db, "DELETE FROM $table WHERE $pk = ?", [$id]);
        flash('Data dihapus.');
    } catch (mysqli_sql_exception $ex) {
        flash('Data tidak bisa dihapus karena masih dipakai data lain.', 'err');
    }
    redirect($back);
}

/**
 * Mengambil baris yang sedang diubah, berdasarkan parameter URL `?edit=ID`.
 *
 * @return array|null Baris data, atau null bila bukan mode ubah / ID tidak ditemukan.
 */
function ambil($db, $table, $pk) {
    if (!isset($_GET['edit'])) {
        return null;
    }
    return row($db, "SELECT * FROM $table WHERE $pk = ?", [(int)$_GET['edit']]);
}
