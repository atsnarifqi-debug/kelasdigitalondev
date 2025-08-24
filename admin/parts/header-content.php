<?php
// Mengambil judul halaman yang sudah diolah di header.php
global $page_title;
?>
<!-- [PERBAIKAN] Header diberi class 'sticky top-0' agar mengambang -->
<header class="bg-white/80 backdrop-blur-lg shadow-sm sticky top-0 z-30 p-4 flex items-center justify-between">
    <div class="flex items-center">
        <button id="menu-toggle-button" class="p-2 rounded-md text-gray-500 hover:bg-gray-100 hover:text-blue-600 transition-colors">
            <i id="menu-icon" class="w-6 h-6"></i>
        </button>
        <h1 class="text-2xl font-semibold text-gray-800 ml-4"><?php echo htmlspecialchars($page_title); ?></h1>
    </div>
    <div class="flex items-center space-x-4">
        <div class="flex items-center space-x-2">
            <span id="admin-name-display" class="font-semibold text-sm text-gray-700"><?php echo htmlspecialchars($_SESSION['admin_name']); ?></span>
            <img id="admin-avatar" src="<?php echo htmlspecialchars($_SESSION['admin_avatar']); ?>" alt="Avatar Admin" class="w-10 h-10 rounded-full cursor-pointer">
        </div>
        <div class="relative">
            <button id="notification-btn" class="relative p-2 rounded-full text-gray-500 hover:bg-gray-100 hover:text-gray-800">
                <i data-lucide="bell" class="w-6 h-6"></i>
                <span id="notification-dot" class="absolute top-2 right-2 block h-2 w-2 rounded-full bg-red-600 ring-2 ring-white"></span>
            </button>
            <div id="notification-dropdown" class="hidden absolute right-0 mt-2 w-80 bg-white rounded-lg shadow-xl overflow-hidden z-20">
                <div class="py-2 px-4 font-semibold text-sm text-gray-700 border-b">Notifikasi</div>
                <div class="divide-y divide-gray-100">
                    <a href="#" class="flex items-start space-x-3 p-4 hover:bg-gray-50">
                        <div class="bg-blue-100 p-2 rounded-full"><i data-lucide="dollar-sign" class="w-4 h-4 text-blue-600"></i></div>
                        <div>
                            <p class="text-sm text-gray-700">Pembayaran baru dari Budi Santoso.</p>
                            <p class="text-xs text-gray-400 mt-1">5 menit yang lalu</p>
                        </div>
                    </a>
                </div>
            </div>
        </div>
    </div>
</header>
