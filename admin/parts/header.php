<?php
// Menentukan judul halaman secara dinamis
$page_title = isset($_GET['page']) ? $_GET['page'] : 'Dashboard';
$page_title = ucwords(str_replace('-', ' ', $page_title));
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($page_title); ?> - Admin SI MUDA</title>
    
    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    
    <!-- Google Fonts: Inter -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    
    <!-- Lucide Icons -->
    <script src="https://unpkg.com/lucide@latest"></script>
    
    <style>
        body {
            font-family: 'Inter', sans-serif;
            overflow-x: hidden;
        }
        ::-webkit-scrollbar { width: 8px; height: 8px; }
        ::-webkit-scrollbar-track { background: #f1f5f9; }
        ::-webkit-scrollbar-thumb { background: #94a3b8; border-radius: 10px; }
        ::-webkit-scrollbar-thumb:hover { background: #64748b; }
        .sidebar-text, .sidebar-logo-text {
            transition: opacity 0.2s ease-in-out, width 0.3s ease-in-out;
            white-space: nowrap;
            overflow: hidden;
            width: 100%;
        }
        .sidebar-logo-text { white-space: normal; }
        nav a, nav button { transition: background-color 0.2s ease-in-out, color 0.2s ease-in-out; }
        .sidebar-collapsed .sidebar-text, .sidebar-collapsed .sidebar-logo-text { opacity: 0; width: 0; pointer-events: none; }
        .sidebar-collapsed nav a, .sidebar-collapsed nav button, .sidebar-collapsed .logout-link { justify-content: center; }
        .sidebar-collapsed .sidebar-link-icon { margin-right: 0; }
        .submenu { max-height: 0; overflow: hidden; transition: max-height 0.3s ease-in-out; }
    </style>
</head>
<body class="bg-gray-50 text-gray-800">
