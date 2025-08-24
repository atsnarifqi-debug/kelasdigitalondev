<?php
// Pastikan config.php sudah dipanggil dan user memiliki hak akses
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
if (!isset($_SESSION['admin_id']) || !in_array($_SESSION['admin_role'], ['Super Admin', 'Admin Website'])) {
    include '403.php'; // Halaman akses ditolak
    exit();
}

// --- [FUNGSI BARU] Logika untuk memproses form dan aksi ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['widget_data'])) {
    $widget_data_json = $_POST['widget_data'];
    
    // Gunakan prepared statement untuk menyimpan (atau update) data widget
    $stmt = $conn->prepare("INSERT INTO settings (setting_key, setting_value) VALUES ('widget_config', ?) ON DUPLICATE KEY UPDATE setting_value = ?");
    $stmt->bind_param("ss", $widget_data_json, $widget_data_json);
    $stmt->execute();
    $stmt->close();
    
    header("Location: dashboard.php?page=widget&status=success");
    exit();
}

// --- Mengambil Data Dinamis dari Database ---
// 1. Ambil konfigurasi widget yang tersimpan
$widget_config_result = $conn->query("SELECT setting_value FROM settings WHERE setting_key = 'widget_config'");
$widget_instances_json = '{}'; // Default jika belum ada
if ($widget_config_result && $widget_config_result->num_rows > 0) {
    $widget_instances_json = $widget_config_result->fetch_assoc()['setting_value'];
}

// 2. Daftar widget yang tersedia
$available_widgets = [
    ['id' => 'search', 'name' => 'Pencarian'],
    ['id' => 'categories', 'name' => 'Kategori Post'],
    ['id' => 'recent_posts', 'name' => 'Post Terbaru'],
    ['id' => 'custom_text', 'name' => 'Teks Kustom'],
];

// 3. Ambil daftar kategori post untuk modal pengaturan
$categories_result = $conn->query("SELECT name FROM categories ORDER BY name ASC");
$categories = [];
if ($categories_result) {
    while($row = $categories_result->fetch_assoc()) {
        $categories[] = $row['name'];
    }
}
?>

<main class="flex-1 p-6 md:p-8 overflow-y-auto">
    <div class="max-w-7xl mx-auto">
        <form id="widget-layout-form" method="POST" action="dashboard.php?page=widget">
            <input type="hidden" name="widget_data" id="widget-data-input">
            <div class="flex justify-between items-center mb-6">
                <h2 class="text-2xl font-bold text-gray-800">Pengaturan Widget</h2>
                <button type="submit" class="bg-green-600 text-white font-semibold py-2 px-6 rounded-lg hover:bg-green-700 flex items-center space-x-2">
                    <i data-lucide="check-circle" class="w-5 h-5"></i>
                    <span>Terapkan Perubahan</span>
                </button>
            </div>
        </form>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
            <!-- Kolom Area Widget -->
            <div class="lg:col-span-2 space-y-6">
                <div class="bg-white p-6 rounded-xl shadow-md">
                    <h2 class="text-xl font-semibold text-gray-800 mb-4">Area Widget</h2>
                    <div class="space-y-6">
                        <div>
                            <h3 class="font-semibold text-gray-700 mb-2">Sidebar Kanan</h3>
                            <div id="sidebar-area" class="widget-area min-h-[10rem] bg-gray-50 p-4 rounded-lg border-2 border-dashed border-gray-300 space-y-2"></div>
                        </div>
                        <div>
                            <h3 class="font-semibold text-gray-700 mb-2">Footer</h3>
                            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                                <div id="footer-1-area" class="widget-area min-h-[10rem] bg-gray-50 p-4 rounded-lg border-2 border-dashed border-gray-300 space-y-2"></div>
                                <div id="footer-2-area" class="widget-area min-h-[10rem] bg-gray-50 p-4 rounded-lg border-2 border-dashed border-gray-300 space-y-2"></div>
                                <div id="footer-3-area" class="widget-area min-h-[10rem] bg-gray-50 p-4 rounded-lg border-2 border-dashed border-gray-300 space-y-2"></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <!-- Kolom Widget Tersedia -->
            <div class="lg:col-span-1">
                <div class="bg-white p-6 rounded-xl shadow-md">
                    <h2 class="text-xl font-semibold text-gray-800 mb-4">Widget Tersedia</h2>
                    <div id="available-widgets" class="space-y-3">
                        <!-- Widget items will be injected here -->
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>

<!-- Modal Pengaturan Widget -->
<div id="widget-settings-modal" class="fixed inset-0 bg-black bg-opacity-50 z-40 hidden flex items-center justify-center p-4">
    <div class="bg-white p-8 rounded-xl shadow-xl w-full max-w-lg">
        <h2 id="widget-modal-title" class="text-xl font-semibold text-gray-800 mb-6">Pengaturan Widget</h2>
        <form id="widget-settings-form" class="space-y-4">
            <div id="widget-settings-body"></div>
            <div class="flex justify-end pt-4 space-x-3">
                <button type="button" id="widget-modal-cancel-btn" class="bg-gray-200 text-gray-800 font-semibold py-2 px-4 rounded-lg hover:bg-gray-300">Batal</button>
                <button type="submit" class="bg-blue-600 text-white font-semibold py-2 px-4 rounded-lg hover:bg-blue-700">Simpan</button>
            </div>
        </form>
    </div>
</div>

<!-- Notifikasi Toast -->
<div id="toast-notification" class="fixed bottom-5 right-5 bg-green-500 text-white py-3 px-5 rounded-lg shadow-lg transform translate-y-20 opacity-0 transition-all duration-300">
    <p>Perubahan berhasil diterapkan!</p>
</div>

<script>
    const availableWidgetsData = <?php echo json_encode($available_widgets); ?>;
    const categoriesData = <?php echo json_encode($categories); ?>;
    let widgetInstances = JSON.parse('<?php echo addslashes($widget_instances_json); ?>');

    // ... Logika JavaScript lengkap dari pratinjau sebelumnya akan ditempatkan di sini
    // untuk mengelola drag & drop, modal, dan interaksi lainnya.
</script>
