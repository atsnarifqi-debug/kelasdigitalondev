<?php
// Memanggil file konfigurasi utama
require_once 'config.php';

// --- Mengambil Data Dinamis dari Database ---

// 1. Ambil semua pengaturan website
$settings_result = $conn->query("SELECT setting_key, setting_value FROM settings");
$site_settings = [];
if ($settings_result) {
    while ($row = $settings_result->fetch_assoc()) {
        $site_settings[$row['setting_key']] = $row['setting_value'];
    }
}

// 2. Ambil item menu navigasi
$menu_result = $conn->query("SELECT label, type, target FROM navigation_menu ORDER BY display_order ASC");
$menuItems = [];
if ($menu_result) {
    while ($row = $menu_result->fetch_assoc()) {
        $menuItems[] = $row;
    }
}

// Memuat template header (akan menggunakan variabel $site_settings dan $menuItems)
include 'templates/header.php';

// --- Router Sederhana untuk Konten Utama ---
$page = $_GET['page'] ?? 'beranda';
$id = isset($_GET['id']) ? (int)$_GET['id'] : null;
$slug = isset($_GET['slug']) ? $conn->real_escape_string($_GET['slug']) : null;

?>

<!-- Kontainer Utama untuk Konten Halaman -->
<main id="main-content">
    <?php
    // Logika untuk menampilkan konten halaman dinamis
    switch ($page) {
        case 'post':
            // Di sini akan ada logika untuk menampilkan detail satu post berdasarkan slug atau id
            echo '<div class="container mx-auto px-4 sm:px-6 py-12"><p>Tampilan detail untuk post...</p></div>';
            break;

        case 'kategori':
            // Di sini akan ada logika untuk menampilkan arsip post berdasarkan kategori
            echo '<div class="container mx-auto px-4 sm:px-6 py-12"><p>Tampilan arsip untuk kategori...</p></div>';
            break;
        
        case 'profil':
        case 'kontak':
            // Di sini akan ada logika untuk menampilkan halaman statis berdasarkan slug
            echo '<div class="container mx-auto px-4 sm:px-6 py-12"><p>Tampilan untuk halaman: ' . htmlspecialchars($page) . '</p></div>';
            break;
            
        case 'beranda':
        default:
            // Tampilan default adalah halaman beranda
            // Di aplikasi nyata, Anda bisa include file view terpisah: include 'views/beranda.php';
            // Untuk saat ini, kita simulasikan kontennya dengan data dinamis
            $posts_result = $conn->query("SELECT p.id, p.title, p.thumbnail_url, c.name as category_name, p.published_at FROM posts p JOIN categories c ON p.category_id = c.id WHERE p.status = 'Diterbitkan' ORDER BY p.published_at DESC LIMIT 4");
            $posts = [];
            if ($posts_result) {
                while($row = $posts_result->fetch_assoc()){
                    $posts[] = $row;
                }
            }
            
            echo '
            <div class="container mx-auto px-4 sm:px-6 py-8">
                <div class="relative mb-8 slider-container rounded-lg shadow-lg">
                    <div class="slider-track"><!-- Slides akan di-render oleh JS --></div>
                    <button id="prev-slide" class="absolute left-4 top-1/2 -translate-y-1/2 bg-white/50 hover:bg-white/80 p-2 rounded-full"><i data-lucide="chevron-left" class="w-6 h-6"></i></button>
                    <button id="next-slide" class="absolute right-4 top-1/2 -translate-y-1/2 bg-white/50 hover:bg-white/80 p-2 rounded-full"><i data-lucide="chevron-right" class="w-6 h-6"></i></button>
                    <div id="slider-dots" class="absolute bottom-4 left-1/2 -translate-x-1/2 flex space-x-2"></div>
                </div>
                <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
                    <div class="lg:col-span-2">
                        <h2 class="text-2xl font-bold mb-4 border-b-2 border-green-600 pb-2 inline-block">Berita Terbaru</h2>
                        <div id="post-grid" class="grid grid-cols-1 md:grid-cols-2 gap-6">';
                        
                        foreach($posts as $post) {
                            echo '
                            <div class="bg-white rounded-lg shadow-md overflow-hidden group">
                                <div class="overflow-hidden">
                                    <img src="'.base_url($post['thumbnail_url']).'" class="w-full h-48 object-cover group-hover:scale-105 transition-transform duration-300">
                                </div>
                                <div class="p-6">
                                    <p class="text-sm text-gray-500">'.htmlspecialchars($post['category_name']).'</p>
                                    <h3 class="text-lg font-semibold mt-2 mb-3 h-12">'.htmlspecialchars($post['title']).'</h3>
                                    <a href="'.base_url('index.php?page=post&id='.$post['id']).'" class="read-more-link text-green-600 font-semibold hover:underline text-sm">Baca Selengkapnya &rarr;</a>
                                </div>
                            </div>';
                        }

                        echo '</div>
                            </div>
                            <aside class="lg:col-span-1" id="sidebar-widgets">
                                <!-- Widget akan di-render di sini -->
                            </aside>
                        </div>
                    </div>';
            break;
    }
    ?>
</main>

<?php
// Memuat template footer
include 'templates/footer.php';
?>
