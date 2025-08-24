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

// Aksi Tambah & Edit Post (via POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['form_type']) && $_POST['form_type'] === 'post') {
    $post_id = $_POST['post_id'] ?? null;
    $title = $conn->real_escape_string($_POST['title']);
    $content = $conn->real_escape_string($_POST['content']);
    $category_id = (int)$_POST['category_id'];
    $status = $_POST['status'];
    $author_id = $_SESSION['admin_id'];
    $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $title)));
    $thumbnail_path = $_POST['existing_thumbnail'] ?? '';

    // Proses upload Gambar Unggulan
    if (isset($_FILES['thumbnail_upload']) && $_FILES['thumbnail_upload']['error'] == 0) {
        $target_dir = "../uploads/posts/";
        if (!is_dir($target_dir)) {
            mkdir($target_dir, 0777, true);
        }
        $file_name = time() . '_' . basename($_FILES["thumbnail_upload"]["name"]);
        $target_file = $target_dir . $file_name;

        if (move_uploaded_file($_FILES["thumbnail_upload"]["tmp_name"], $target_file)) {
            // Hapus gambar lama jika ada dan bukan placeholder
            if (!empty($thumbnail_path) && strpos($thumbnail_path, 'placehold.co') === false && file_exists("../" . $thumbnail_path)) {
                unlink("../" . $thumbnail_path);
            }
            $thumbnail_path = 'uploads/posts/' . $file_name;
        }
    }

    if ($post_id) {
        // Logika UPDATE
        $stmt = $conn->prepare("UPDATE posts SET title = ?, slug = ?, content = ?, thumbnail_url = ?, category_id = ?, status = ? WHERE id = ?");
        $stmt->bind_param("ssssisi", $title, $slug, $content, $thumbnail_path, $category_id, $status, $post_id);
    } else {
        // Logika INSERT
        $published_at = ($status === 'Diterbitkan') ? date('Y-m-d H:i:s') : null;
        $stmt = $conn->prepare("INSERT INTO posts (title, slug, content, thumbnail_url, author_id, category_id, status, published_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("ssssiiss", $title, $slug, $content, $thumbnail_path, $author_id, $category_id, $status, $published_at);
    }
    $stmt->execute();
    $stmt->close();
    
    header("Location: dashboard.php?page=post&status=success");
    exit();
}

// Aksi Hapus Post (via GET)
if (isset($_GET['action']) && $_GET['action'] === 'delete_post' && isset($_GET['id'])) {
    $post_id_to_delete = (int)$_GET['id'];
    // Ambil path gambar untuk dihapus dari server
    $stmt = $conn->prepare("SELECT thumbnail_url FROM posts WHERE id = ?");
    $stmt->bind_param("i", $post_id_to_delete);
    $stmt->execute();
    $result = $stmt->get_result();
    if($row = $result->fetch_assoc()){
        if(!empty($row['thumbnail_url']) && file_exists("../" . $row['thumbnail_url'])){
            unlink("../" . $row['thumbnail_url']);
        }
    }
    $stmt->close();

    // Hapus data dari database
    $stmt = $conn->prepare("DELETE FROM posts WHERE id = ?");
    $stmt->bind_param("i", $post_id_to_delete);
    $stmt->execute();
    $stmt->close();
    header("Location: dashboard.php?page=post&status=deleted");
    exit();
}

// --- Mengambil Data Dinamis dari Database ---
$posts_result = $conn->query("SELECT p.id, p.title, p.thumbnail_url, p.status, p.published_at, a.name as author_name, c.name as category_name, p.content, p.category_id FROM posts p JOIN admins a ON p.author_id = a.id JOIN categories c ON p.category_id = c.id ORDER BY p.created_at DESC");
$posts = [];
if ($posts_result) {
    while ($row = $posts_result->fetch_assoc()) {
        $posts[] = $row;
    }
}

$categories_result = $conn->query("SELECT id, name FROM categories ORDER BY name ASC");
$categories = [];
if ($categories_result) {
    while ($row = $categories_result->fetch_assoc()) {
        $categories[] = $row;
    }
}
?>

<main class="flex-1 p-6 md:p-8 overflow-y-auto">
    <div class="max-w-7xl mx-auto">
        <div class="bg-white p-6 rounded-xl shadow-md">
            <div class="flex flex-col md:flex-row justify-between items-start md:items-center mb-4 gap-4">
                <h2 class="text-xl font-semibold text-gray-800">Daftar Post</h2>
                <div class="flex items-center space-x-2 w-full md:w-auto">
                    <button id="filter-btn" class="bg-gray-200 text-gray-800 font-semibold py-2 px-4 rounded-lg hover:bg-gray-300 flex items-center space-x-2">
                        <i data-lucide="filter" class="w-5 h-5"></i>
                        <span>Filter</span>
                    </button>
                    <button id="add-post-btn" title="Tambah Post Baru" class="p-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700">
                        <i data-lucide="plus" class="w-5 h-5"></i>
                    </button>
                </div>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left">
                    <thead>
                        <tr class="bg-gray-50 border-b">
                            <th class="p-4 font-semibold text-gray-600">Judul</th>
                            <th class="p-4 font-semibold text-gray-600">Penulis</th>
                            <th class="p-4 font-semibold text-gray-600">Kategori</th>
                            <th class="p-4 font-semibold text-gray-600">Tanggal Terbit</th>
                            <th class="p-4 font-semibold text-gray-600">Status</th>
                            <th class="p-4 font-semibold text-gray-600 text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody id="post-table-body">
                        <!-- Konten diisi oleh JavaScript -->
                    </tbody>
                </table>
            </div>
            <div id="pagination-controls" class="flex justify-between items-center mt-4">
                <span id="pagination-info" class="text-sm text-gray-600"></span>
                <div class="flex space-x-2">
                    <button id="prev-page-btn" class="p-2 bg-gray-200 rounded-lg hover:bg-gray-300 disabled:opacity-50 disabled:cursor-not-allowed">
                        <i data-lucide="chevron-left" class="w-5 h-5"></i>
                    </button>
                    <button id="next-page-btn" class="p-2 bg-gray-200 rounded-lg hover:bg-gray-300 disabled:opacity-50 disabled:cursor-not-allowed">
                        <i data-lucide="chevron-right" class="w-5 h-5"></i>
                    </button>
                </div>
            </div>
        </div>
    </div>
</main>

<!-- Modals -->
<div id="post-modal" class="fixed inset-0 bg-black bg-opacity-50 z-40 hidden flex items-center justify-center p-4">
    <div class="bg-white p-8 rounded-xl shadow-xl w-full max-w-3xl max-h-[90vh] flex flex-col">
        <h2 id="modal-title" class="text-xl font-semibold text-gray-800 mb-6 flex-shrink-0">Tambah Post Baru</h2>
        <form id="post-form" method="POST" action="dashboard.php?page=post" enctype="multipart/form-data" class="flex-1 overflow-y-auto pr-2 space-y-4">
            <input type="hidden" name="form_type" value="post">
            <input type="hidden" id="post-id" name="post_id">
            <input type="hidden" id="existing-thumbnail" name="existing_thumbnail">
            <div>
                <label for="modal-post-title" class="block text-sm font-medium text-gray-700 mb-1">Judul Post</label>
                <input type="text" id="modal-post-title" name="title" class="w-full px-3 py-2 border border-gray-300 rounded-lg" required>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Gambar Unggulan (Thumbnail)</label>
                <div class="mt-1 flex items-center space-x-4">
                    <img id="thumbnail-preview" src="https://placehold.co/200x100/E2E8F0/4A5568?text=Pratinjau" class="w-48 h-24 rounded-lg object-cover bg-gray-100">
                    <label for="thumbnail-upload" class="cursor-pointer bg-white py-2 px-3 border border-gray-300 rounded-md shadow-sm text-sm font-medium text-gray-700 hover:bg-gray-50">
                        <span>Ganti Gambar</span>
                        <input id="thumbnail-upload" name="thumbnail_upload" type="file" class="sr-only" accept="image/*">
                    </label>
                </div>
            </div>
            <div>
                <label for="modal-post-category" class="block text-sm font-medium text-gray-700 mb-1">Kategori</label>
                <select id="modal-post-category" name="category_id" class="w-full py-2 px-3 border border-gray-300 rounded-lg">
                    <?php foreach ($categories as $category): ?>
                        <option value="<?php echo $category['id']; ?>"><?php echo htmlspecialchars($category['name']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label for="editor-container" class="block text-sm font-medium text-gray-700 mb-1">Konten</label>
                <input type="hidden" name="content" id="quill-content">
                <div id="editor-container"></div>
            </div>
             <div>
                <label for="modal-post-status" class="block text-sm font-medium text-gray-700 mb-1">Status</label>
                <select id="modal-post-status" name="status" class="w-full py-2 px-3 border border-gray-300 rounded-lg">
                    <option value="Diterbitkan">Diterbitkan</option>
                    <option value="Draf">Simpan sebagai Draf</option>
                </select>
            </div>
        </form>
        <div class="flex justify-end pt-4 space-x-3 flex-shrink-0 border-t mt-6">
            <button type="button" id="modal-cancel-btn" class="bg-gray-200 text-gray-800 font-semibold py-2 px-4 rounded-lg hover:bg-gray-300">Batal</button>
            <button type="submit" form="post-form" class="bg-blue-600 text-white font-semibold py-2 px-4 rounded-lg hover:bg-blue-700">Simpan</button>
        </div>
    </div>
</div>

<script>
    const postsData = <?php echo json_encode($posts); ?>;
    let posts = [...postsData];
    // ... Logika JavaScript lengkap dari pratinjau sebelumnya akan ditempatkan di sini
</script>
