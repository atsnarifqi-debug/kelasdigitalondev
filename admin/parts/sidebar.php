<?php
// Pastikan config.php sudah dipanggil sebelumnya dan session sudah dimulai
if (session_status() == PHP_SESSION_NONE) {
    header("Location: index.php");
    exit();
}
// Ambil halaman saat ini dari parameter URL untuk menandai menu aktif
$current_page = $_GET['page'] ?? 'dashboard';
?>
<aside id="sidebar" class="bg-white shadow-md fixed inset-y-0 left-0 transition-all duration-300 ease-in-out z-30 transform flex flex-col">
    <div class="p-4 flex items-center justify-center h-[68px] flex-shrink-0">
        <a href="dashboard.php" class="flex items-center space-x-3 w-full">
            <img id="app-logo" src="https://placehold.co/40x40/3B82F6/FFFFFF?text=SM" alt="Logo Aplikasi" class="w-10 h-10 rounded-md flex-shrink-0">
            <div class="sidebar-logo-text">
                <p id="app-title" class="text-lg font-bold text-gray-800 leading-tight">SI MUDA</p>
                <p id="app-description" class="text-xs text-gray-500 leading-snug">Sistem Informasi</p>
            </div>
        </a>
    </div>
    <nav class="flex-1 mt-4 px-4 overflow-y-auto">
        <a href="dashboard.php" data-menu-item="dashboard" class="flex items-center px-4 py-3 text-gray-600 hover:bg-gray-100 hover:text-gray-800 rounded-lg">
            <i data-lucide="layout-dashboard" class="w-5 h-5 mr-3 sidebar-link-icon"></i>
            <span class="sidebar-text">Dashboard</span>
        </a>

        <?php // Menu untuk Admin Website dan Super Admin ?>
        <?php if ($_SESSION['admin_role'] === 'Super Admin' || $_SESSION['admin_role'] === 'Admin Website'): ?>
        <div>
            <button id="website-menu-toggle" class="flex items-center justify-between w-full px-4 py-3 mt-2 text-gray-600 hover:bg-gray-100 hover:text-gray-800 rounded-lg">
                <span class="flex items-center">
                    <i data-lucide="layout-template" class="w-5 h-5 mr-3 sidebar-link-icon"></i>
                    <span class="sidebar-text">Manajemen Website</span>
                </span>
                <i id="website-menu-icon" data-lucide="chevron-down" class="w-4 h-4 sidebar-text transition-transform duration-300"></i>
            </button>
            <div id="website-submenu" class="submenu sidebar-text">
                <div class="pl-8 py-1 space-y-1">
                    <a href="dashboard.php?page=post" data-menu-item="post" class="block px-4 py-2 text-sm text-gray-600 rounded-lg hover:bg-gray-100">Post</a>
                    <a href="dashboard.php?page=halaman" data-menu-item="halaman" class="block px-4 py-2 text-sm text-gray-600 rounded-lg hover:bg-gray-100">Halaman</a>
                    <a href="dashboard.php?page=galeri" data-menu-item="galeri" class="block px-4 py-2 text-sm text-gray-600 rounded-lg hover:bg-gray-100">Galeri Foto/Video</a>
                    <a href="dashboard.php?page=pengumuman" data-menu-item="pengumuman" class="block px-4 py-2 text-sm text-gray-600 rounded-lg hover:bg-gray-100">Manajemen Pengumuman</a>
                    <a href="dashboard.php?page=slider" data-menu-item="slider" class="block px-4 py-2 text-sm text-gray-600 rounded-lg hover:bg-gray-100">Manajemen Slider/Hero</a>
                    <a href="dashboard.php?page=kontak-masuk" data-menu-item="kontak" class="block px-4 py-2 text-sm text-gray-600 rounded-lg hover:bg-gray-100">Data Kontak Masuk</a>
                    <div>
                        <button id="appearance-menu-toggle" class="flex items-center justify-between w-full px-4 py-2 text-sm text-gray-600 rounded-lg hover:bg-gray-100">
                            <span>Tampilan</span>
                            <i id="appearance-menu-icon" data-lucide="chevron-down" class="w-4 h-4 transition-transform duration-300"></i>
                        </button>
                        <div id="appearance-submenu" class="submenu pl-4">
                            <a href="dashboard.php?page=tema" data-menu-item="tema" class="block px-4 py-2 text-sm text-gray-600 rounded-lg hover:bg-gray-100">Tema</a>
                            <a href="dashboard.php?page=menu-navigasi" data-menu-item="navigasi" class="block px-4 py-2 text-sm text-gray-600 rounded-lg hover:bg-gray-100">Menu Navigasi</a>
                            <a href="dashboard.php?page=widget" data-menu-item="widget" class="block px-4 py-2 text-sm text-gray-600 rounded-lg hover:bg-gray-100">Widget</a>
                        </div>
                    </div>
                    <a href="dashboard.php?page=pengaturan-website" data-menu-item="setting-website" class="block px-4 py-2 text-sm text-gray-600 rounded-lg hover:bg-gray-100">Setting Website</a>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <?php // Menu untuk Admin Keuangan dan Super Admin ?>
        <?php if ($_SESSION['admin_role'] === 'Super Admin' || $_SESSION['admin_role'] === 'Admin Keuangan'): ?>
        <a href="dashboard.php?page=pembayaran-input" data-menu-item="input-pembayaran" class="flex items-center px-4 py-3 mt-2 text-gray-600 hover:bg-gray-100 hover:text-gray-800 rounded-lg">
            <i data-lucide="dollar-sign" class="w-5 h-5 mr-3 sidebar-link-icon"></i>
            <span class="sidebar-text">Input Pembayaran</span>
        </a>
        <a href="dashboard.php?page=pembayaran-setting" data-menu-item="setting-pembayaran" class="flex items-center px-4 py-3 mt-2 text-gray-600 hover:bg-gray-100 hover:text-gray-800 rounded-lg">
            <i data-lucide="sliders-horizontal" class="w-5 h-5 mr-3 sidebar-link-icon"></i>
            <span class="sidebar-text">Setting Pembayaran</span>
        </a>
        <a href="dashboard.php?page=data-siswa" data-menu-item="data-siswa" class="flex items-center px-4 py-3 mt-2 text-gray-600 hover:bg-gray-100 hover:text-gray-800 rounded-lg">
            <i data-lucide="users" class="w-5 h-5 mr-3 sidebar-link-icon"></i>
            <span class="sidebar-text">Data Siswa</span>
        </a>
        <a href="dashboard.php?page=laporan" data-menu-item="laporan" class="flex items-center px-4 py-3 mt-2 text-gray-600 hover:bg-gray-100 hover:text-gray-800 rounded-lg">
            <i data-lucide="file-text" class="w-5 h-5 mr-3 sidebar-link-icon"></i>
            <span class="sidebar-text">Laporan</span>
        </a>
        <?php endif; ?>

        <?php // Menu khusus Super Admin ?>
        <?php if ($_SESSION['admin_role'] === 'Super Admin'): ?>
        <a href="dashboard.php?page=pengaturan-admin" data-menu-item="setting-admin" class="flex items-center px-4 py-3 mt-2 text-gray-600 hover:bg-gray-100 hover:text-gray-800 rounded-lg">
            <i data-lucide="user-cog" class="w-5 h-5 mr-3 sidebar-link-icon"></i>
            <span class="sidebar-text">Setting Admin</span>
        </a>
        <a href="dashboard.php?page=pengaturan" data-menu-item="pengaturan" class="flex items-center px-4 py-3 mt-2 text-gray-600 hover:bg-gray-100 hover:text-gray-800 rounded-lg">
            <i data-lucide="settings" class="w-5 h-5 mr-3 sidebar-link-icon"></i>
            <span class="sidebar-text">Pengaturan</span>
        </a>
        <?php endif; ?>
    </nav>
    <div class="p-4 bg-white border-t border-gray-100 flex-shrink-0">
         <a href="auth.php?action=logout" class="flex items-center px-4 py-3 text-red-600 hover:bg-red-50 rounded-lg logout-link">
            <i data-lucide="log-out" class="w-5 h-5 mr-3 sidebar-link-icon"></i>
            <span class="sidebar-text">Logout</span>
        </a>
    </div>
</aside>
