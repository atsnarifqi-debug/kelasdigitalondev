<?php
// Pastikan config.php sudah dipanggil oleh file dashboard.php utama
if (session_status() == PHP_SESSION_NONE) {
    // Redirect jika file diakses langsung
    header("Location: ../index.php");
    exit();
}

// --- [FUNGSI BARU] Logika untuk memproses form dan aksi ---

// Aksi Hapus Album (via GET)
if (isset($_GET['action']) && $_GET['action'] === 'delete_album' && isset($_GET['id'])) {
    $album_id_to_delete = (int)$_GET['id'];
    // Di aplikasi nyata, tambahkan logika untuk menghapus file-file media dari server
    $stmt = $conn->prepare("DELETE FROM albums WHERE id = ?");
    $stmt->bind_param("i", $album_id_to_delete);
    $stmt->execute();
    $stmt->close();
    header("Location: dashboard.php?page=galeri&status=deleted");
    exit();
}

// Aksi Tambah Album & Upload Media (via POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'add_album') {
        $album_title = $_POST['album_title'] ?? 'Album Tanpa Judul';
        $cover_image = 'uploads/galeri/default_cover.png'; // Path default
        
        $stmt = $conn->prepare("INSERT INTO albums (title, cover_image_url) VALUES (?, ?)");
        $stmt->bind_param("ss", $album_title, $cover_image);
        $stmt->execute();
        $stmt->close();
    } 
    elseif ($_POST['action'] === 'upload_media') {
        $album_id = $_POST['album_id'];
        $media_title = $_POST['media_title'];
        
        if (isset($_FILES['media_file']) && $_FILES['media_file']['error'] == 0) {
            $target_dir = "../uploads/galeri/";
            if (!is_dir($target_dir)) {
                mkdir($target_dir, 0777, true);
            }
            $file_name = time() . '_' . basename($_FILES["media_file"]["name"]);
            $target_file = $target_dir . $file_name;

            if (move_uploaded_file($_FILES["media_file"]["tmp_name"], $target_file)) {
                $media_path_for_db = 'uploads/galeri/' . $file_name;
                $media_type = strpos($_FILES['media_file']['type'], 'video') !== false ? 'video' : 'image';

                $stmt = $conn->prepare("INSERT INTO media (album_id, type, url, title) VALUES (?, ?, ?, ?)");
                $stmt->bind_param("isss", $album_id, $media_type, $media_path_for_db, $media_title);
                $stmt->execute();
                $stmt->close();
            }
        }
    }
    header("Location: dashboard.php?page=galeri&status=success");
    exit();
}


// --- Mengambil Data Dinamis dari Database ---
$albums_query = $conn->query("SELECT * FROM albums ORDER BY title ASC");
$albums = [];
if ($albums_query) {
    while ($album_row = $albums_query->fetch_assoc()) {
        $media_query = $conn->prepare("SELECT * FROM media WHERE album_id = ? ORDER BY uploaded_at DESC");
        $media_query->bind_param("i", $album_row['id']);
        $media_query->execute();
        $media_result = $media_query->get_result();
        $media_items = [];
        while ($media_row = $media_result->fetch_assoc()) {
            $media_items[] = $media_row;
        }
        $album_row['media'] = $media_items;
        $albums[] = $album_row;
        $media_query->close();
    }
}
?>

<main class="flex-1 p-6 md:p-8 overflow-y-auto">
    <div class="max-w-7xl mx-auto">
        <!-- Tampilan Album -->
        <div id="album-view">
            <div class="flex flex-col md:flex-row justify-between items-start md:items-center mb-6 gap-4">
                <h2 class="text-xl font-semibold text-gray-800">Album Galeri</h2>
                <div class="flex items-center space-x-2">
                    <button id="add-album-btn" class="bg-blue-600 text-white font-semibold py-2 px-4 rounded-lg hover:bg-blue-700 flex items-center space-x-2">
                        <i data-lucide="plus" class="w-5 h-5"></i>
                        <span>Tambah Album</span>
                    </button>
                </div>
            </div>
            <div id="album-grid" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-6">
                <!-- Album cards akan di-render oleh JavaScript -->
            </div>
        </div>

        <!-- Tampilan Detail Album (Hidden by default) -->
        <div id="album-detail-view" class="hidden">
            <!-- Konten detail album akan di-render oleh JavaScript -->
        </div>
    </div>
</main>

<!-- Modals -->
<div id="album-modal" class="fixed inset-0 bg-black bg-opacity-50 z-40 hidden flex items-center justify-center p-4">
    <div class="bg-white p-8 rounded-xl shadow-xl w-full max-w-md">
        <h2 class="text-xl font-semibold text-gray-800 mb-6">Tambah Album Baru</h2>
        <form action="dashboard.php?page=galeri" method="POST">
            <input type="hidden" name="action" value="add_album">
            <div>
                <label for="album-title-input" class="block text-sm font-medium text-gray-700 mb-1">Judul Album</label>
                <input type="text" id="album-title-input" name="album_title" class="w-full px-3 py-2 border border-gray-300 rounded-lg" required>
            </div>
            <div class="flex justify-end pt-6 space-x-3">
                <button type="button" id="album-modal-cancel-btn" class="bg-gray-200 text-gray-800 font-semibold py-2 px-4 rounded-lg hover:bg-gray-300">Batal</button>
                <button type="submit" class="bg-blue-600 text-white font-semibold py-2 px-4 rounded-lg hover:bg-blue-700">Simpan Album</button>
            </div>
        </form>
    </div>
</div>

<div id="upload-modal" class="fixed inset-0 bg-black bg-opacity-50 z-40 hidden flex items-center justify-center p-4">
    <div class="bg-white p-8 rounded-xl shadow-xl w-full max-w-lg">
        <h2 class="text-xl font-semibold text-gray-800 mb-6">Unggah Media Baru</h2>
        <form id="upload-form" action="dashboard.php?page=galeri" method="POST" enctype="multipart/form-data" class="space-y-4">
            <input type="hidden" name="action" value="upload_media">
            <input type="hidden" id="album-id-input" name="album_id">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">File Media</label>
                <div class="mt-1 flex justify-center px-6 pt-5 pb-6 border-2 border-gray-300 border-dashed rounded-md">
                    <div class="space-y-1 text-center">
                        <i data-lucide="upload-cloud" class="mx-auto h-12 w-12 text-gray-400"></i>
                        <div class="flex text-sm text-gray-600">
                            <label for="file-upload" class="relative cursor-pointer bg-white rounded-md font-medium text-blue-600 hover:text-blue-500">
                                <span>Pilih file</span>
                                <input id="file-upload" name="media_file" type="file" class="sr-only" accept="image/*,video/*" required>
                            </label>
                            <p class="pl-1">atau tarik dan lepas</p>
                        </div>
                        <p class="text-xs text-gray-500">PNG, JPG, MP4 hingga 25MB</p>
                        <p id="file-name-preview" class="text-sm text-gray-800 font-semibold mt-2"></p>
                    </div>
                </div>
            </div>
            <div>
                <label for="media-title" class="block text-sm font-medium text-gray-700 mb-1">Judul Media</label>
                <input type="text" id="media-title" name="media_title" class="w-full px-3 py-2 border border-gray-300 rounded-lg" required>
            </div>
            <div class="flex justify-end pt-4 space-x-3">
                <button type="button" id="upload-modal-cancel-btn" class="bg-gray-200 text-gray-800 font-semibold py-2 px-4 rounded-lg hover:bg-gray-300">Batal</button>
                <button type="submit" class="bg-blue-600 text-white font-semibold py-2 px-4 rounded-lg hover:bg-blue-700">Unggah</button>
            </div>
        </form>
    </div>
</div>

<div id="preview-modal" class="fixed inset-0 bg-black bg-opacity-75 z-50 hidden flex items-center justify-center p-4">
    <div class="relative bg-white rounded-lg max-w-3xl max-h-full">
        <button id="preview-modal-close-btn" class="absolute -top-4 -right-4 bg-white rounded-full p-1 text-gray-600 hover:text-gray-900">
            <i data-lucide="x" class="w-6 h-6"></i>
        </button>
        <div id="preview-content" class="p-2"></div>
    </div>
</div>

<script>
    const albumsData = <?php echo json_encode($albums); ?>;
    // ... Logika JavaScript lengkap dari pratinjau sebelumnya akan ditempatkan di sini
</script>
