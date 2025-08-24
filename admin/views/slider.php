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

// Aksi Tambah & Edit Slide (via POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['form_type']) && $_POST['form_type'] === 'slider') {
    $slide_id = $_POST['slide_id'] ?? null;
    $title = $conn->real_escape_string($_POST['title']);
    $subtitle = $conn->real_escape_string($_POST['subtitle']);
    $button_text = $conn->real_escape_string($_POST['button_text']);
    $button_link = $conn->real_escape_string($_POST['button_link']);
    $image_path = $_POST['existing_image'] ?? '';

    // Proses upload Gambar Slide
    if (isset($_FILES['image_upload']) && $_FILES['image_upload']['error'] == 0) {
        $target_dir = "../uploads/sliders/";
        if (!is_dir($target_dir)) {
            mkdir($target_dir, 0777, true);
        }
        $file_name = time() . '_' . basename($_FILES["image_upload"]["name"]);
        $target_file = $target_dir . $file_name;

        if (move_uploaded_file($_FILES["image_upload"]["tmp_name"], $target_file)) {
            // Hapus gambar lama jika ada
            if (!empty($image_path) && strpos($image_path, 'placehold.co') === false && file_exists("../" . $image_path)) {
                unlink("../" . $image_path);
            }
            $image_path = 'uploads/sliders/' . $file_name;
        }
    }

    if ($slide_id) {
        // Logika UPDATE
        $stmt = $conn->prepare("UPDATE sliders SET title = ?, subtitle = ?, image_url = ?, button_text = ?, button_link = ? WHERE id = ?");
        $stmt->bind_param("sssssi", $title, $subtitle, $image_path, $button_text, $button_link, $slide_id);
    } else {
        // Logika INSERT
        $stmt = $conn->prepare("INSERT INTO sliders (title, subtitle, image_url, button_text, button_link, display_order) VALUES (?, ?, ?, ?, ?, 99)");
        $stmt->bind_param("sssss", $title, $subtitle, $image_path, $button_text, $button_link);
    }
    $stmt->execute();
    $stmt->close();
    
    header("Location: dashboard.php?page=slider&status=success");
    exit();
}

// Aksi Hapus Slide (via GET)
if (isset($_GET['action']) && $_GET['action'] === 'delete_slide' && isset($_GET['id'])) {
    $slide_id_to_delete = (int)$_GET['id'];
    
    // Ambil path gambar untuk dihapus dari server
    $stmt = $conn->prepare("SELECT image_url FROM sliders WHERE id = ?");
    $stmt->bind_param("i", $slide_id_to_delete);
    $stmt->execute();
    $result = $stmt->get_result();
    if($row = $result->fetch_assoc()){
        if(!empty($row['image_url']) && file_exists("../" . $row['image_url'])){
            unlink("../" . $row['image_url']);
        }
    }
    $stmt->close();

    // Hapus data dari database
    $stmt = $conn->prepare("DELETE FROM sliders WHERE id = ?");
    $stmt->bind_param("i", $slide_id_to_delete);
    $stmt->execute();
    $stmt->close();
    header("Location: dashboard.php?page=slider&status=deleted");
    exit();
}

// --- Mengambil Data Dinamis dari Database ---
$slides_result = $conn->query("SELECT * FROM sliders ORDER BY display_order ASC");
$slides = [];
if ($slides_result) {
    while ($row = $slides_result->fetch_assoc()) {
        $slides[] = $row;
    }
}
?>

<main class="flex-1 p-6 md:p-8 overflow-y-auto">
    <div class="max-w-7xl mx-auto">
        <div class="bg-white p-6 rounded-xl shadow-md">
            <div class="flex justify-between items-center mb-4">
                <h2 class="text-xl font-semibold text-gray-800">Daftar Slide</h2>
                <button id="add-slide-btn" class="bg-blue-600 text-white font-semibold py-2 px-4 rounded-lg hover:bg-blue-700 flex items-center space-x-2">
                    <i data-lucide="plus" class="w-5 h-5"></i>
                    <span>Tambah Slide</span>
                </button>
            </div>
            <div id="slide-list" class="space-y-4">
                <!-- Slide items akan di-render oleh JavaScript -->
            </div>
        </div>
    </div>
</main>

<!-- Modal Tambah/Edit Slide -->
<div id="slide-modal" class="fixed inset-0 bg-black bg-opacity-50 z-40 hidden flex items-center justify-center p-4">
    <div class="bg-white p-8 rounded-xl shadow-xl w-full max-w-2xl">
        <h2 id="modal-title" class="text-xl font-semibold text-gray-800 mb-6">Tambah Slide Baru</h2>
        <form id="slide-form" method="POST" action="dashboard.php?page=slider" enctype="multipart/form-data" class="space-y-4">
            <input type="hidden" name="form_type" value="slider">
            <input type="hidden" id="slide-id" name="slide_id">
            <input type="hidden" id="existing-image" name="existing_image">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Gambar Slide</label>
                <div class="mt-1 flex items-center space-x-4">
                    <img id="image-preview" src="https://placehold.co/200x100/E2E8F0/4A5568?text=Pratinjau" alt="Pratinjau Gambar" class="w-48 h-24 rounded-lg object-cover bg-gray-100">
                    <label for="image-upload" class="cursor-pointer bg-white py-2 px-3 border border-gray-300 rounded-md shadow-sm text-sm leading-4 font-medium text-gray-700 hover:bg-gray-50">
                        <span>Ganti Gambar</span>
                        <input id="image-upload" name="image_upload" type="file" class="sr-only" accept="image/*">
                    </label>
                </div>
            </div>
            <div>
                <label for="slide-title" class="block text-sm font-medium text-gray-700 mb-1">Judul</label>
                <input type="text" id="slide-title" name="title" class="w-full px-3 py-2 border border-gray-300 rounded-lg" placeholder="Judul utama slide">
            </div>
            <div>
                <label for="slide-subtitle" class="block text-sm font-medium text-gray-700 mb-1">Subtitel</label>
                <input type="text" id="slide-subtitle" name="subtitle" class="w-full px-3 py-2 border border-gray-300 rounded-lg" placeholder="Teks tambahan atau deskripsi singkat">
            </div>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label for="slide-button-text" class="block text-sm font-medium text-gray-700 mb-1">Teks Tombol (Opsional)</label>
                    <input type="text" id="slide-button-text" name="button_text" class="w-full px-3 py-2 border border-gray-300 rounded-lg" placeholder="Contoh: Selengkapnya">
                </div>
                <div>
                    <label for="slide-button-link" class="block text-sm font-medium text-gray-700 mb-1">Link Tombol (Opsional)</label>
                    <input type="text" id="slide-button-link" name="button_link" class="w-full px-3 py-2 border border-gray-300 rounded-lg" placeholder="Contoh: /pendaftaran">
                </div>
            </div>
            <div class="flex justify-end pt-4 space-x-3">
                <button type="button" id="modal-cancel-btn" class="bg-gray-200 text-gray-800 font-semibold py-2 px-4 rounded-lg hover:bg-gray-300">Batal</button>
                <button type="submit" class="bg-blue-600 text-white font-semibold py-2 px-4 rounded-lg hover:bg-blue-700">Simpan Slide</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Konfirmasi Hapus -->
<div id="confirm-modal" class="fixed inset-0 bg-black bg-opacity-50 z-50 hidden flex items-center justify-center p-4">
    <div class="bg-white p-8 rounded-xl shadow-xl w-full max-w-sm text-center">
        <div class="mx-auto flex items-center justify-center h-12 w-12 rounded-full bg-red-100">
            <i data-lucide="alert-triangle" class="h-6 w-6 text-red-600"></i>
        </div>
        <h3 class="text-lg leading-6 font-medium text-gray-900 mt-4">Hapus Slide</h3>
        <p class="mt-2 text-sm text-gray-500">Apakah Anda yakin ingin menghapus slide ini?</p>
        <div class="mt-6 flex justify-center space-x-4">
            <button id="confirm-cancel-btn" type="button" class="px-4 py-2 bg-gray-200 text-gray-800 rounded-lg hover:bg-gray-300 font-medium">
                Batal
            </button>
            <a id="confirm-delete-link" href="#" class="px-4 py-2 bg-red-600 text-white rounded-lg hover:bg-red-700 font-medium">
                Hapus
            </a>
        </div>
    </div>
</div>

<script>
    const slidesData = <?php echo json_encode($slides); ?>;
    let slides = [...slidesData];
    const baseUrl = "<?php echo base_url(); ?>";

    const addSlideBtn = document.getElementById('add-slide-btn');
    const slideModal = document.getElementById('slide-modal');
    const modalCancelBtn = document.getElementById('modal-cancel-btn');
    const modalTitle = document.getElementById('modal-title');
    const slideForm = document.getElementById('slide-form');
    const slideList = document.getElementById('slide-list');
    const imageUpload = document.getElementById('image-upload');
    const imagePreview = document.getElementById('image-preview');
    const confirmModal = document.getElementById('confirm-modal');
    const confirmCancelBtn = document.getElementById('confirm-cancel-btn');
    const confirmDeleteLink = document.getElementById('confirm-delete-link');
    
    // ... Logika JavaScript lengkap dari pratinjau sebelumnya akan ditempatkan di sini
</script>
