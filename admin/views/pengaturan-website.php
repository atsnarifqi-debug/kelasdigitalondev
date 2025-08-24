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
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Fungsi bantuan untuk mengunggah file
    function handle_upload($file_input_name, $current_value, $upload_folder) {
        global $conn;
        if (isset($_FILES[$file_input_name]) && $_FILES[$file_input_name]['error'] == 0) {
            $target_dir = "../uploads/" . $upload_folder . "/";
            if (!is_dir($target_dir)) {
                mkdir($target_dir, 0777, true);
            }
            $file_name = time() . '_' . basename($_FILES[$file_input_name]["name"]);
            $target_file = $target_dir . $file_name;

            if (move_uploaded_file($_FILES[$file_input_name]["tmp_name"], $target_file)) {
                // Hapus file lama jika ada dan bukan placeholder
                if (!empty($current_value) && strpos($current_value, 'placehold.co') === false && file_exists("../" . $current_value)) {
                    unlink("../" . $current_value);
                }
                return 'uploads/' . $upload_folder . '/' . $file_name;
            }
        }
        return $current_value;
    }

    // Ambil semua settings dari database untuk mendapatkan nilai saat ini
    $current_settings_result = $conn->query("SELECT * FROM settings");
    $current_settings = [];
    while($row = $current_settings_result->fetch_assoc()) {
        $current_settings[$row['setting_key']] = $row['setting_value'];
    }

    // Proses upload file
    $new_logo = handle_upload('site_logo', $current_settings['siteLogo'], 'site');
    $new_favicon = handle_upload('site_favicon', $current_settings['siteFavicon'], 'site');

    // Data yang akan diupdate
    $settings_to_update = [
        'siteTitle' => $_POST['site_title'],
        'siteTagline' => $_POST['site_tagline'],
        'siteCopyright' => $_POST['site_copyright'],
        'contactAddress' => $_POST['contact_address'],
        'contactEmail' => $_POST['contact_email'],
        'contactPhone' => $_POST['contact_phone'],
        'socialFacebook' => $_POST['social_facebook'],
        'socialInstagram' => $_POST['social_instagram'],
        'socialYoutube' => $_POST['social_youtube'],
        'socialTiktok' => $_POST['social_tiktok'],
        'siteLogo' => $new_logo,
        'siteFavicon' => $new_favicon,
    ];

    // Lakukan update ke database
    $stmt = $conn->prepare("UPDATE settings SET setting_value = ? WHERE setting_key = ?");
    foreach ($settings_to_update as $key => $value) {
        $stmt->bind_param("ss", $value, $key);
        $stmt->execute();
    }
    $stmt->close();

    header("Location: dashboard.php?page=pengaturan-website&status=success");
    exit();
}

// --- Mengambil Data Dinamis dari Database ---
$settings_result = $conn->query("SELECT * FROM settings");
$settings = [];
if ($settings_result) {
    while ($row = $settings_result->fetch_assoc()) {
        $settings[$row['setting_key']] = $row['setting_value'];
    }
}
?>

<main class="flex-1 p-6 md:p-8 overflow-y-auto">
    <div class="max-w-4xl mx-auto space-y-8">
        <form id="website-settings-form" method="POST" action="dashboard.php?page=pengaturan-website" enctype="multipart/form-data">
            <!-- Pengaturan Umum -->
            <div class="bg-white p-8 rounded-xl shadow-md">
                <h2 class="text-xl font-semibold text-gray-800 mb-6">Pengaturan Umum</h2>
                <div class="space-y-6">
                    <div>
                        <label for="site-title" class="block text-sm font-medium text-gray-700 mb-1">Judul Website</label>
                        <input type="text" name="site_title" id="site-title" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500" value="<?php echo htmlspecialchars($settings['siteTitle']); ?>">
                    </div>
                    <div>
                        <label for="site-tagline" class="block text-sm font-medium text-gray-700 mb-1">Tagline</label>
                        <input type="text" name="site_tagline" id="site-tagline" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500" value="<?php echo htmlspecialchars($settings['siteTagline']); ?>">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Logo Website</label>
                        <div class="mt-1 flex items-center space-x-4">
                            <img id="logo-website-preview" src="<?php echo base_url(htmlspecialchars($settings['siteLogo'])); ?>" alt="Logo Website preview" class="h-10 rounded-md object-contain bg-gray-100 p-1">
                            <label for="logo-website-upload" class="cursor-pointer bg-white py-2 px-3 border border-gray-300 rounded-md shadow-sm text-sm leading-4 font-medium text-gray-700 hover:bg-gray-50">
                                <span>Ganti Logo</span>
                                <input id="logo-website-upload" name="site_logo" type="file" class="sr-only" accept="image/*">
                            </label>
                        </div>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Favicon</label>
                        <div class="mt-1 flex items-center space-x-4">
                            <img id="favicon-preview" src="<?php echo base_url(htmlspecialchars($settings['siteFavicon'])); ?>" alt="Favicon preview" class="w-8 h-8 rounded-md object-cover bg-gray-100">
                            <label for="favicon-upload" class="cursor-pointer bg-white py-2 px-3 border border-gray-300 rounded-md shadow-sm text-sm leading-4 font-medium text-gray-700 hover:bg-gray-50">
                                <span>Ganti Favicon</span>
                                <input id="favicon-upload" name="site_favicon" type="file" class="sr-only" accept="image/png, image/x-icon">
                            </label>
                        </div>
                    </div>
                    <div>
                        <label for="site-copyright" class="block text-sm font-medium text-gray-700 mb-1">Teks Copyright</label>
                        <input type="text" name="site_copyright" id="site-copyright" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500" value="<?php echo htmlspecialchars($settings['siteCopyright']); ?>">
                    </div>
                </div>
            </div>

            <!-- Informasi Kontak & Sosial Media -->
            <div class="bg-white p-8 rounded-xl shadow-md mt-8">
                <h2 class="text-xl font-semibold text-gray-800 mb-6">Kontak & Sosial Media</h2>
                <div class="space-y-6">
                    <div>
                        <label for="contact-address" class="block text-sm font-medium text-gray-700 mb-1">Alamat</label>
                        <textarea name="contact_address" id="contact-address" rows="3" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500"><?php echo htmlspecialchars($settings['contactAddress']); ?></textarea>
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <label for="contact-email" class="block text-sm font-medium text-gray-700 mb-1">Email</label>
                            <input type="email" name="contact_email" id="contact-email" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500" value="<?php echo htmlspecialchars($settings['contactEmail']); ?>">
                        </div>
                        <div>
                            <label for="contact-phone" class="block text-sm font-medium text-gray-700 mb-1">Telepon</label>
                            <input type="tel" name="contact_phone" id="contact-phone" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500" value="<?php echo htmlspecialchars($settings['contactPhone']); ?>">
                        </div>
                    </div>
                     <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <label for="social-facebook" class="block text-sm font-medium text-gray-700 mb-1">Facebook URL</label>
                            <input type="url" name="social_facebook" id="social-facebook" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500" value="<?php echo htmlspecialchars($settings['socialFacebook']); ?>">
                        </div>
                        <div>
                            <label for="social-instagram" class="block text-sm font-medium text-gray-700 mb-1">Instagram URL</label>
                            <input type="url" name="social_instagram" id="social-instagram" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500" value="<?php echo htmlspecialchars($settings['socialInstagram']); ?>">
                        </div>
                    </div>
                     <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <label for="social-youtube" class="block text-sm font-medium text-gray-700 mb-1">YouTube URL</label>
                            <input type="url" name="social_youtube" id="social-youtube" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500" value="<?php echo htmlspecialchars($settings['socialYoutube']); ?>">
                        </div>
                        <div>
                            <label for="social-tiktok" class="block text-sm font-medium text-gray-700 mb-1">TikTok URL</label>
                            <input type="url" name="social_tiktok" id="social-tiktok" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500" value="<?php echo htmlspecialchars($settings['socialTiktok']); ?>">
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="flex justify-end pt-8">
                <button type="submit" class="bg-blue-600 text-white font-semibold py-2 px-6 rounded-lg hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500 transition-colors">
                    Simpan Semua Perubahan
                </button>
            </div>
        </form>
    </div>
</main>

<script>
    const faviconUpload = document.getElementById('favicon-upload');
    const faviconPreview = document.getElementById('favicon-preview');
    const logoWebsiteUpload = document.getElementById('logo-website-upload');
    const logoWebsitePreview = document.getElementById('logo-website-preview');

    const handleImageUpload = (e, previewElement) => {
        const file = e.target.files[0];
        if (file) {
            const reader = new FileReader();
            reader.onload = (event) => {
                previewElement.src = event.target.result;
            };
            reader.readAsDataURL(file);
        }
    };

    faviconUpload.addEventListener('change', (e) => handleImageUpload(e, faviconPreview));
    logoWebsiteUpload.addEventListener('change', (e) => handleImageUpload(e, logoWebsitePreview));
</script>
