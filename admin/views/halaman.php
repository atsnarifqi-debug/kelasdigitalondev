<?php
// Pastikan config.php sudah dipanggil oleh file dashboard.php utama
if (session_status() == PHP_SESSION_NONE) {
    header("Location: ../index.php");
    exit();
}

// --- [FUNGSI BARU] Logika untuk memproses form dan aksi ---

// Aksi Tambah & Edit Halaman (via POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['form_type']) && $_POST['form_type'] === 'page') {
    $page_id = $_POST['page_id'] ?? null;
    $title = $_POST['title'];
    $content = $_POST['content'];
    $slug = '/' . strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $title)));
    $author_id = $_SESSION['admin_id'];
    $header_image_path = $_POST['existing_header_image'] ?? '';

    // Proses upload Gambar Header
    if (isset($_FILES['header_image_upload']) && $_FILES['header_image_upload']['error'] == 0) {
        $target_dir = "../uploads/pages/";
        if (!is_dir($target_dir)) {
            mkdir($target_dir, 0777, true);
        }
        $file_name = time() . '_' . basename($_FILES["header_image_upload"]["name"]);
        $target_file = $target_dir . $file_name;

        if (move_uploaded_file($_FILES["header_image_upload"]["tmp_name"], $target_file)) {
            $header_image_path = 'uploads/pages/' . $file_name;
        }
    }

    if ($page_id) {
        // Logika UPDATE
        $stmt = $conn->prepare("UPDATE pages SET title = ?, slug = ?, content = ?, header_image_url = ? WHERE id = ?");
        $stmt->bind_param("ssssi", $title, $slug, $content, $header_image_path, $page_id);
    } else {
        // Logika INSERT
        $stmt = $conn->prepare("INSERT INTO pages (title, slug, content, header_image_url, author_id) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("ssssi", $title, $slug, $content, $header_image_path, $author_id);
    }
    $stmt->execute();
    $stmt->close();
    
    header("Location: dashboard.php?page=halaman&status=success");
    exit();
}

// Aksi Hapus Halaman (via GET)
if (isset($_GET['action']) && $_GET['action'] === 'delete_page' && isset($_GET['id'])) {
    $page_id_to_delete = (int)$_GET['id'];
    // Di aplikasi nyata, hapus juga file gambar terkait dari server
    $stmt = $conn->prepare("DELETE FROM pages WHERE id = ?");
    $stmt->bind_param("i", $page_id_to_delete);
    $stmt->execute();
    $stmt->close();
    header("Location: dashboard.php?page=halaman&status=deleted");
    exit();
}

// --- Mengambil Data Dinamis dari Database ---
$pages_result = $conn->query("SELECT p.id, p.title, p.slug, p.updated_at, a.name as author_name FROM pages p JOIN admins a ON p.author_id = a.id ORDER BY p.title ASC");
$pages = [];
if ($pages_result) {
    while ($row = $pages_result->fetch_assoc()) {
        $pages[] = $row;
    }
}
?>

<main class="flex-1 p-6 md:p-8 overflow-y-auto">
    <div class="max-w-7xl mx-auto">
        <div class="bg-white p-6 rounded-xl shadow-md">
            <div class="flex justify-between items-center mb-4">
                <h2 class="text-xl font-semibold text-gray-800">Daftar Halaman Statis</h2>
                <button id="add-page-btn" class="bg-blue-600 text-white font-semibold py-2 px-4 rounded-lg hover:bg-blue-700 flex items-center space-x-2">
                    <i data-lucide="plus" class="w-5 h-5"></i>
                    <span>Tambah Halaman</span>
                </button>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left">
                    <thead>
                        <tr class="bg-gray-50 border-b">
                            <th class="p-4 font-semibold text-gray-600">Judul Halaman</th>
                            <th class="p-4 font-semibold text-gray-600">URL Slug</th>
                            <th class="p-4 font-semibold text-gray-600">Terakhir Diedit</th>
                            <th class="p-4 font-semibold text-gray-600 text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody id="page-table-body">
                        <?php foreach ($pages as $page): ?>
                        <tr class="border-b hover:bg-gray-50" data-page-id="<?php echo $page['id']; ?>">
                            <td class="p-4 font-medium"><?php echo htmlspecialchars($page['title']); ?></td>
                            <td class="p-4 text-gray-500"><?php echo htmlspecialchars($page['slug']); ?></td>
                            <td class="p-4"><?php echo date('d M Y', strtotime($page['updated_at'])); ?></td>
                            <td class="p-4 flex space-x-2 justify-center">
                                <button class="edit-btn text-gray-500 hover:text-blue-600 p-1" title="Edit"><i data-lucide="edit" class="w-4 h-4"></i></button>
                                <button class="delete-btn text-gray-500 hover:text-red-600 p-1" title="Hapus"><i data-lucide="trash-2" class="w-4 h-4"></i></button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</main>

<!-- Modal Tambah/Edit Halaman -->
<div id="page-modal" class="fixed inset-0 bg-black bg-opacity-50 z-40 hidden flex items-center justify-center p-4">
    <div class="bg-white p-8 rounded-xl shadow-xl w-full max-w-3xl max-h-[90vh] flex flex-col">
        <h2 id="page-modal-title" class="text-xl font-semibold text-gray-800 mb-6 flex-shrink-0">Tambah Halaman Baru</h2>
        <form id="page-form" method="POST" action="dashboard.php?page=halaman" enctype="multipart/form-data" class="flex-1 overflow-y-auto pr-2 space-y-4">
            <input type="hidden" name="form_type" value="page">
            <input type="hidden" id="page-id" name="page_id">
            <input type="hidden" id="existing-header-image" name="existing_header_image">
            <div>
                <label for="page-title" class="block text-sm font-medium text-gray-700 mb-1">Judul Halaman</label>
                <input type="text" id="page-title" name="title" class="w-full px-3 py-2 border border-gray-300 rounded-lg" required>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Gambar Header (Opsional)</label>
                <div class="mt-1 flex items-center space-x-4">
                    <img id="header-image-preview" src="https://placehold.co/200x100/E2E8F0/4A5568?text=Pratinjau" alt="Header preview" class="w-48 h-24 rounded-lg object-cover bg-gray-100">
                    <label for="header-image-upload" class="cursor-pointer bg-white py-2 px-3 border border-gray-300 rounded-md shadow-sm text-sm font-medium text-gray-700 hover:bg-gray-50">
                        <span>Ganti Gambar</span>
                        <input id="header-image-upload" name="header_image_upload" type="file" class="sr-only" accept="image/*">
                    </label>
                </div>
            </div>
            <div>
                <label for="editor-container" class="block text-sm font-medium text-gray-700 mb-1">Konten</label>
                <input type="hidden" name="content" id="quill-content">
                <div id="editor-container"></div>
            </div>
        </form>
        <div class="flex justify-end pt-4 space-x-3 flex-shrink-0 border-t mt-6">
            <button type="button" id="page-modal-cancel-btn" class="bg-gray-200 text-gray-800 font-semibold py-2 px-4 rounded-lg hover:bg-gray-300">Batal</button>
            <button type="submit" form="page-form" class="bg-blue-600 text-white font-semibold py-2 px-4 rounded-lg hover:bg-blue-700">Simpan</button>
        </div>
    </div>
</div>

<!-- Modal Konfirmasi Hapus -->
<div id="confirm-modal" class="fixed inset-0 bg-black bg-opacity-50 z-50 hidden flex items-center justify-center p-4">
    <div class="bg-white p-8 rounded-xl shadow-xl w-full max-w-sm text-center">
        <div class="mx-auto flex items-center justify-center h-12 w-12 rounded-full bg-red-100">
            <i data-lucide="alert-triangle" class="h-6 w-6 text-red-600"></i>
        </div>
        <h3 class="text-lg leading-6 font-medium text-gray-900 mt-4">Hapus Halaman</h3>
        <div class="mt-2">
            <p id="confirm-message" class="text-sm text-gray-500">Apakah Anda yakin ingin menghapus halaman ini? Aksi ini tidak dapat dibatalkan.</p>
        </div>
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
    const pagesData = <?php echo json_encode($pages); ?>;
    let pages = [...pagesData];
    
    // ... Logika JavaScript lengkap dari pratinjau sebelumnya akan ditempatkan di sini
    // untuk mengelola modal, editor Quill, dan interaksi lainnya.
</script>
