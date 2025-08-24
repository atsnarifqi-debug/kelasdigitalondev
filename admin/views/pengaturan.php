<?php
// Pastikan config.php sudah dipanggil dan user adalah Super Admin
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
if (!isset($_SESSION['admin_id']) || $_SESSION['admin_role'] !== 'Super Admin') {
    include '403.php'; // Halaman akses ditolak
    exit();
}

// --- [FUNGSI BARU] Logika untuk memproses form dan aksi ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Fungsi bantuan untuk mengunggah file
    function handle_app_upload($file_input_name, $current_value, $conn) {
        if (isset($_FILES[$file_input_name]) && $_FILES[$file_input_name]['error'] == 0) {
            $target_dir = "../uploads/site/";
            if (!is_dir($target_dir)) {
                mkdir($target_dir, 0777, true);
            }
            $file_name = "app_logo_" . time() . "_" . basename($_FILES[$file_input_name]["name"]);
            $target_file = $target_dir . $file_name;

            if (move_uploaded_file($_FILES[$file_input_name]["tmp_name"], $target_file)) {
                // Hapus file lama jika ada
                if (!empty($current_value) && strpos($current_value, 'placehold.co') === false && file_exists("../" . $current_value)) {
                    unlink("../" . $current_value);
                }
                return 'uploads/site/' . $file_name;
            }
        }
        return $current_value;
    }

    // Ambil nilai saat ini dari database
    $current_settings_result = $conn->query("SELECT setting_key, setting_value FROM settings WHERE setting_key = 'appLogo'");
    $current_logo = $current_settings_result->fetch_assoc()['setting_value'] ?? '';

    // Proses upload file
    $new_logo = handle_app_upload('app_logo', $current_logo, $conn);

    // Data yang akan diupdate
    $settings_to_update = [
        'appTitle' => $_POST['app_title'],
        'appDescription' => $_POST['app_description'],
        'appLogo' => $new_logo,
    ];

    // Lakukan update ke database
    $stmt = $conn->prepare("UPDATE settings SET setting_value = ? WHERE setting_key = ?");
    foreach ($settings_to_update as $key => $value) {
        $stmt->bind_param("ss", $value, $key);
        $stmt->execute();
    }
    $stmt->close();

    header("Location: dashboard.php?page=pengaturan&status=success");
    exit();
}

// --- Mengambil Data Dinamis dari Database ---
$settings_result = $conn->query("SELECT * FROM settings WHERE setting_key IN ('appTitle', 'appDescription', 'appLogo')");
$settings = [];
if ($settings_result) {
    while ($row = $settings_result->fetch_assoc()) {
        $settings[$row['setting_key']] = $row['setting_value'];
    }
}
?>

<main class="flex-1 p-6 md:p-8 overflow-y-auto">
    <div class="max-w-4xl mx-auto">
        <div class="bg-white p-8 rounded-xl shadow-md">
            <h2 class="text-xl font-semibold text-gray-800 mb-6">Pengaturan Aplikasi Admin</h2>
            <form id="app-settings-form" method="POST" action="dashboard.php?page=pengaturan" enctype="multipart/form-data" class="space-y-6">
                
                <div>
                    <label for="app-title" class="block text-sm font-medium text-gray-700 mb-1">Judul Aplikasi</label>
                    <input type="text" name="app_title" id="app-title-input" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500" value="<?php echo htmlspecialchars($settings['appTitle'] ?? 'SI MUDA'); ?>">
                    <p class="text-xs text-gray-500 mt-1">Nama yang muncul di sidebar admin.</p>
                </div>

                <div>
                    <label for="app-description" class="block text-sm font-medium text-gray-700 mb-1">Deskripsi Aplikasi</label>
                    <input type="text" name="app_description" id="app-description-input" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500" value="<?php echo htmlspecialchars($settings['appDescription'] ?? 'Sistem Informasi'); ?>">
                     <p class="text-xs text-gray-500 mt-1">Deskripsi singkat di bawah judul aplikasi.</p>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Logo Aplikasi</label>
                    <div class="mt-1 flex items-center space-x-4">
                        <img id="app-logo-preview" src="<?php echo base_url(htmlspecialchars($settings['appLogo'] ?? '')); ?>" alt="Logo Aplikasi" class="w-12 h-12 rounded-lg object-contain bg-gray-100 p-1">
                        <label for="app-logo-upload" class="cursor-pointer bg-white py-2 px-3 border border-gray-300 rounded-md shadow-sm text-sm leading-4 font-medium text-gray-700 hover:bg-gray-50">
                            <span>Ganti Logo</span>
                            <input id="app-logo-upload" name="app_logo" type="file" class="sr-only" accept="image/*">
                        </label>
                    </div>
                     <p class="text-xs text-gray-500 mt-1">Logo yang muncul di sidebar admin (disarankan rasio 1:1).</p>
                </div>

                <div class="flex justify-end pt-4 border-t">
                    <button type="submit" class="bg-blue-600 text-white font-semibold py-2 px-6 rounded-lg hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500 transition-colors">
                        Simpan Pengaturan
                    </button>
                </div>
            </form>
        </div>
    </div>
</main>

<script>
    const appLogoUpload = document.getElementById('app-logo-upload');
    const appLogoPreview = document.getElementById('app-logo-preview');

    appLogoUpload.addEventListener('change', (e) => {
        const file = e.target.files[0];
        if (file) {
            const reader = new FileReader();
            reader.onload = (event) => {
                appLogoPreview.src = event.target.result;
            };
            reader.readAsDataURL(file);
        }
    });
</script>
