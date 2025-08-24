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

// Aksi untuk mengaktifkan tema baru (via POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['activate_theme'])) {
    $new_theme_id = $conn->real_escape_string($_POST['theme_id']);

    // Gunakan prepared statement untuk update data di tabel settings
    $stmt = $conn->prepare("UPDATE settings SET setting_value = ? WHERE setting_key = 'activeTheme'");
    if ($stmt) {
        $stmt->bind_param("s", $new_theme_id);
        $stmt->execute();
        $stmt->close();
    }
    
    header("Location: dashboard.php?page=tema&status=success");
    exit();
}

// --- Mengambil Data Dinamis dari Database ---

// 1. Ambil tema yang sedang aktif dari database
$active_theme_result = $conn->query("SELECT setting_value FROM settings WHERE setting_key = 'activeTheme'");
$active_theme = 'forest'; // Default theme
if ($active_theme_result && $active_theme_result->num_rows > 0) {
    $active_theme = $active_theme_result->fetch_assoc()['setting_value'];
}

// 2. Daftar tema yang tersedia (bisa juga diambil dari database atau folder di masa depan)
$themes = [
    ['id' => 'light', 'name' => 'Light', 'preview' => 'https://placehold.co/600x400/FFFFFF/333333?text=Light+Theme'],
    ['id' => 'dark', 'name' => 'Dark', 'preview' => 'https://placehold.co/600x400/333333/FFFFFF?text=Dark+Theme'],
    ['id' => 'ocean', 'name' => 'Ocean Blue', 'preview' => 'https://placehold.co/600x400/006994/FFFFFF?text=Ocean+Theme'],
    ['id' => 'forest', 'name' => 'Forest Green', 'preview' => 'https://placehold.co/600x400/166534/FFFFFF?text=Forest+Theme'],
];
?>

<main class="flex-1 p-6 md:p-8 overflow-y-auto">
    <div class="max-w-7xl mx-auto">
        <div class="bg-white p-6 rounded-xl shadow-md">
            <h2 class="text-xl font-semibold text-gray-800 mb-4">Pilih Tema Website</h2>
            <?php if (isset($_GET['status']) && $_GET['status'] === 'success'): ?>
                <div class="bg-green-100 border-l-4 border-green-500 text-green-700 p-4 mb-4" role="alert">
                    <p>Tema berhasil diperbarui!</p>
                </div>
            <?php endif; ?>
            <div id="theme-grid" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
                <?php foreach ($themes as $theme): ?>
                    <?php $isActive = ($theme['id'] === $active_theme); ?>
                    <div class="border-4 rounded-xl overflow-hidden shadow-md transition-all <?php echo $isActive ? 'border-blue-500' : 'border-transparent'; ?>">
                        <img src="<?php echo htmlspecialchars($theme['preview']); ?>" alt="<?php echo htmlspecialchars($theme['name']); ?>" class="w-full h-48 object-cover">
                        <div class="p-4 bg-white flex justify-between items-center">
                            <h3 class="font-semibold text-gray-800"><?php echo htmlspecialchars($theme['name']); ?></h3>
                            <?php if ($isActive): ?>
                                <div class="flex items-center space-x-2 text-green-600 font-semibold">
                                    <i data-lucide="check-circle-2" class="w-5 h-5"></i>
                                    <span>Aktif</span>
                                </div>
                            <?php else: ?>
                                <form method="POST" action="dashboard.php?page=tema">
                                    <input type="hidden" name="theme_id" value="<?php echo $theme['id']; ?>">
                                    <button type="submit" name="activate_theme" class="bg-blue-600 text-white font-semibold py-1 px-3 rounded-lg hover:bg-blue-700 text-sm">Aktifkan</button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</main>
