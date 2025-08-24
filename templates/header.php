<?php
// Pastikan config.php sudah dipanggil di file index.php
// File ini menggunakan variabel $site_settings dan $menuItems dari index.php

// Jika variabel tidak ada (misalnya saat file diakses langsung), berikan nilai default
if (!isset($site_settings)) {
    $site_settings = [
        'title' => 'SI MUDA - Sekolah Multimedia Digital',
        'tagline' => 'Mencetak Generasi Kreatif dan Inovatif',
        'logo' => 'https://placehold.co/128x32/3B82F6/FFFFFF?text=Logo',
    ];
}
if (!isset($menuItems)) {
     $menuItems = [
        ['label' => 'Beranda', 'type' => 'halaman', 'target' => 'beranda'],
        ['label' => 'Profil', 'type' => 'halaman', 'target' => 'profil'],
    ];
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($site_settings['title']); ?></title>
    
    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    
    <!-- Google Fonts: Inter -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    
    <!-- Lucide Icons -->
    <script src="https://unpkg.com/lucide@latest"></script>
    
    <style>
        body {
            font-family: 'Inter', sans-serif;
        }
        /* Style kustom lainnya bisa ditambahkan di assets/css/style.css */
    </style>
</head>
<body class="bg-gray-100 text-gray-800">

    <!-- Header -->
    <header class="bg-white/80 backdrop-blur-lg shadow-sm sticky top-0 z-50">
        <div class="container mx-auto px-6 py-4 flex justify-between items-center">
            <a href="<?php echo base_url(); ?>" class="flex items-center space-x-3">
                <img id="website-logo" src="<?php echo base_url(htmlspecialchars($site_settings['logo'])); ?>" alt="Logo Website" class="h-8 sm:h-10">
                <div class="hidden sm:flex flex-col leading-tight">
                    <span id="website-title" class="text-lg font-bold text-gray-800"><?php echo htmlspecialchars($site_settings['title']); ?></span>
                    <span id="website-description" class="text-xs text-gray-500"><?php echo htmlspecialchars($site_settings['tagline']); ?></span>
                </div>
            </a>
            <nav class="hidden md:flex space-x-8 items-center" id="desktop-nav">
                <?php foreach ($menuItems as $item): ?>
                    <a href="<?php echo base_url('index.php?page=' . htmlspecialchars($item['target'])); ?>" class="nav-link text-gray-600 hover:text-green-600 font-medium"><?php echo htmlspecialchars($item['label']); ?></a>
                <?php endforeach; ?>
            </nav>
            <button id="mobile-menu-btn" class="md:hidden">
                <i data-lucide="menu" class="w-6 h-6"></i>
            </button>
        </div>
        <!-- Mobile Menu -->
        <div id="mobile-nav" class="hidden md:hidden bg-white border-t">
             <?php foreach ($menuItems as $item): ?>
                <a href="<?php echo base_url('index.php?page=' . htmlspecialchars($item['target'])); ?>" class="block py-3 px-6 hover:bg-gray-50"><?php echo htmlspecialchars($item['label']); ?></a>
            <?php endforeach; ?>
        </div>
    </header>
