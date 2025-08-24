<?php
// Memanggil file konfigurasi untuk memulai session dan koneksi database
require_once '../config.php';

// 1. Cek Sesi Login
if (!isset($_SESSION['admin_id'])) {
    header("Location: index.php");
    exit();
}

// 2. Menangani semua aksi (POST/GET) sebelum HTML di-render
$page = $_GET['page'] ?? 'dashboard';
$action_file = "actions/{$page}_actions.php"; // Mencari file aksi yang sesuai

// Memproses aksi jika file-nya ada
if (file_exists($action_file)) {
    include $action_file;
}

// 3. Ambil Informasi dari Session
$admin_role = $_SESSION['admin_role'];

// 4. Logika Routing dan Hak Akses (Role-Based Access Control)
$website_pages = ['dashboard', 'post', 'halaman', 'galeri', 'pengumuman', 'slider', 'kontak-masuk', 'tema', 'menu-navigasi', 'widget', 'setting-website'];
$keuangan_pages = ['dashboard', 'pembayaran-input', 'pembayaran-setting', 'laporan', 'data-siswa', 'kelola-kelas', 'naik-kelas', 'import-siswa'];

if ($admin_role === 'Admin Website' && !in_array($page, $website_pages)) {
    $page = '403'; // Halaman akses ditolak
}
if ($admin_role === 'Admin Keuangan' && !in_array($page, $keuangan_pages)) {
    $page = '403'; // Halaman akses ditolak
}

$view_file = "views/{$page}.php";

// 5. Render Tampilan
include 'parts/header.php';
include 'parts/sidebar.php';
?>

<!-- [PERBAIKAN] Wrapper utama untuk konten di sebelah kanan sidebar -->
<div id="main-content-wrapper" class="relative md:ml-64 transition-all duration-300 ease-in-out">
    
    <?php 
    // Memuat header halaman yang akan mengambang
    include 'parts/header-content.php'; 

    // Memuat konten halaman dinamis (yang akan scroll di bawah header)
    if (file_exists($view_file)) {
        include $view_file;
    } else {
        include 'views/404.php'; 
    }
    ?>

</div>

<?php
// Memuat skrip JS dan tag penutup
include 'parts/footer.php';
?>
