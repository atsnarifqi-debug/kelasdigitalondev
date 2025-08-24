<?php
/**
 * File Konfigurasi Utama
 *
 * File ini berisi semua pengaturan dasar untuk aplikasi,
 * termasuk koneksi database, pengaturan session, dan fungsi bantuan.
 * File ini harus dipanggil pertama kali di setiap halaman PHP.
 */

// 1. Memulai atau melanjutkan session
// Ini penting untuk melacak status login admin.
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// 2. Pengaturan Zona Waktu
// Mengatur zona waktu ke Waktu Indonesia Barat (WIB).
date_default_timezone_set('Asia/Jakarta');

// 3. Pengaturan Koneksi Database
// Ganti nilai-nilai ini jika pengaturan database Anda berbeda.
define('DB_HOST', 'localhost');
define('DB_USER', 'root'); // Pengguna default untuk XAMPP
define('DB_PASS', '');     // Password default untuk XAMPP (kosong)
define('DB_NAME', 'sekolah_simuda');

// 4. Membuat Koneksi ke Database
$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

// 5. Cek Koneksi
// Jika koneksi gagal, hentikan aplikasi dan tampilkan pesan error.
if ($conn->connect_error) {
    die("Koneksi database gagal: " . $conn->connect_error);
}

/**
 * 6. Fungsi Bantuan (Helper Function)
 * Fungsi ini membuat URL absolut ke file atau halaman di dalam proyek.
 * Ini sangat berguna agar semua tautan dan path gambar bekerja dengan baik
 * baik di server lokal maupun di hosting nanti.
 *
 * @param string $path Path tambahan yang ingin ditambahkan ke URL dasar.
 * @return string URL lengkap.
 */
function base_url($path = '') {
    // Sesuaikan 'simuda' dengan nama folder proyek Anda di htdocs
    $folder_name = 'simuda'; 
    return sprintf(
        "%s://%s/%s/%s",
        isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] != 'off' ? 'https' : 'http',
        $_SERVER['SERVER_NAME'],
        $folder_name,
        $path
    );
}
?>
