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

// Aksi Tambah & Edit Pengumuman (via POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['form_type']) && $_POST['form_type'] === 'announcement') {
    $announcement_id = $_POST['announcement_id'] ?? null;
    $title = $conn->real_escape_string($_POST['title']);
    $content = $conn->real_escape_string($_POST['content']);
    $status = $_POST['status'];

    if ($announcement_id) {
        // Logika UPDATE
        $published_at = ($status === 'Diterbitkan') ? date('Y-m-d H:i:s') : null;
        $stmt = $conn->prepare("UPDATE announcements SET title = ?, content = ?, status = ?, published_at = ? WHERE id = ?");
        $stmt->bind_param("ssssi", $title, $content, $status, $published_at, $announcement_id);
    } else {
        // Logika INSERT
        $published_at = ($status === 'Diterbitkan') ? date('Y-m-d H:i:s') : null;
        $stmt = $conn->prepare("INSERT INTO announcements (title, content, status, published_at) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("ssss", $title, $content, $status, $published_at);
    }
    $stmt->execute();
    $stmt->close();
    
    header("Location: dashboard.php?page=pengumuman&status=success");
    exit();
}

// Aksi Hapus Pengumuman (via GET)
if (isset($_GET['action']) && $_GET['action'] === 'delete_announcement' && isset($_GET['id'])) {
    $announcement_id_to_delete = (int)$_GET['id'];
    $stmt = $conn->prepare("DELETE FROM announcements WHERE id = ?");
    $stmt->bind_param("i", $announcement_id_to_delete);
    $stmt->execute();
    $stmt->close();
    header("Location: dashboard.php?page=pengumuman&status=deleted");
    exit();
}

// --- Mengambil Data Dinamis dari Database ---
$announcements_result = $conn->query("SELECT id, title, status, published_at, content FROM announcements ORDER BY created_at DESC");
$announcements = [];
if ($announcements_result) {
    while ($row = $announcements_result->fetch_assoc()) {
        $announcements[] = $row;
    }
}
?>

<main class="flex-1 p-6 md:p-8 overflow-y-auto">
    <div class="max-w-7xl mx-auto">
        <div class="bg-white p-6 rounded-xl shadow-md">
            <div class="flex justify-between items-center mb-4">
                <h2 class="text-xl font-semibold text-gray-800">Daftar Pengumuman</h2>
                <button id="add-announcement-btn" class="bg-blue-600 text-white font-semibold py-2 px-4 rounded-lg hover:bg-blue-700 flex items-center space-x-2">
                    <i data-lucide="plus" class="w-5 h-5"></i>
                    <span>Tambah Pengumuman</span>
                </button>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left">
                    <thead>
                        <tr class="bg-gray-50 border-b">
                            <th class="p-4 font-semibold text-gray-600">Judul</th>
                            <th class="p-4 font-semibold text-gray-600">Status</th>
                            <th class="p-4 font-semibold text-gray-600">Tanggal Terbit</th>
                            <th class="p-4 font-semibold text-gray-600 text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody id="announcement-table-body">
                        <?php foreach ($announcements as $announcement): ?>
                        <tr class="border-b hover:bg-gray-50" data-id="<?php echo $announcement['id']; ?>">
                            <td class="p-4 font-medium"><?php echo htmlspecialchars($announcement['title']); ?></td>
                            <td class="p-4">
                                <?php if ($announcement['status'] === 'Diterbitkan'): ?>
                                    <span class="px-2 py-1 text-xs bg-green-100 text-green-800 rounded-full font-medium">Diterbitkan</span>
                                <?php else: ?>
                                    <span class="px-2 py-1 text-xs bg-yellow-100 text-yellow-800 rounded-full font-medium">Draf</span>
                                <?php endif; ?>
                            </td>
                            <td class="p-4"><?php echo $announcement['published_at'] ? date('d F Y', strtotime($announcement['published_at'])) : '-'; ?></td>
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

<!-- Modal Tambah/Edit Pengumuman -->
<div id="announcement-modal" class="fixed inset-0 bg-black bg-opacity-50 z-40 hidden flex items-center justify-center p-4">
    <div class="bg-white p-8 rounded-xl shadow-xl w-full max-w-2xl">
        <h2 id="modal-title" class="text-xl font-semibold text-gray-800 mb-6">Tambah Pengumuman Baru</h2>
        <form id="announcement-form" method="POST" action="dashboard.php?page=pengumuman" class="space-y-4">
            <input type="hidden" name="form_type" value="announcement">
            <input type="hidden" id="announcement-id" name="announcement_id">
            <div>
                <label for="modal-title-input" class="block text-sm font-medium text-gray-700 mb-1">Judul Pengumuman</label>
                <input type="text" id="modal-title-input" name="title" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500" required>
            </div>
            <div>
                <label for="modal-content-input" class="block text-sm font-medium text-gray-700 mb-1">Isi Pengumuman</label>
                <textarea id="modal-content-input" name="content" rows="8" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500"></textarea>
            </div>
            <div>
                <label for="modal-status-select" class="block text-sm font-medium text-gray-700 mb-1">Status</label>
                <select id="modal-status-select" name="status" class="w-full py-2 px-3 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500">
                    <option value="Diterbitkan">Diterbitkan</option>
                    <option value="Draf">Simpan sebagai Draf</option>
                </select>
            </div>
            <div class="flex justify-end pt-4 space-x-3">
                <button type="button" id="modal-cancel-btn" class="bg-gray-200 text-gray-800 font-semibold py-2 px-4 rounded-lg hover:bg-gray-300">Batal</button>
                <button type="submit" class="bg-blue-600 text-white font-semibold py-2 px-4 rounded-lg hover:bg-blue-700">Simpan</button>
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
        <h3 class="text-lg leading-6 font-medium text-gray-900 mt-4">Hapus Pengumuman</h3>
        <p class="mt-2 text-sm text-gray-500">Apakah Anda yakin ingin menghapus pengumuman ini? Aksi ini tidak dapat dibatalkan.</p>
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
    const announcementsData = <?php echo json_encode($announcements); ?>;
    
    const addAnnouncementBtn = document.getElementById('add-announcement-btn');
    const announcementModal = document.getElementById('announcement-modal');
    const modalCancelBtn = document.getElementById('modal-cancel-btn');
    const modalTitle = document.getElementById('modal-title');
    const announcementForm = document.getElementById('announcement-form');
    const announcementTableBody = document.getElementById('announcement-table-body');
    const confirmModal = document.getElementById('confirm-modal');
    const confirmCancelBtn = document.getElementById('confirm-cancel-btn');
    const confirmDeleteLink = document.getElementById('confirm-delete-link');
    
    let onConfirmAction = null;

    const openModal = (title) => {
        modalTitle.textContent = title;
        announcementModal.classList.remove('hidden');
    };
    const closeModal = () => {
        announcementModal.classList.add('hidden');
        announcementForm.reset();
        document.getElementById('announcement-id').value = '';
    };

    addAnnouncementBtn.addEventListener('click', () => openModal('Tambah Pengumuman Baru'));
    modalCancelBtn.addEventListener('click', closeModal);
    
    const openConfirmModal = (deleteUrl) => {
        confirmDeleteLink.href = deleteUrl;
        confirmModal.classList.remove('hidden');
    };
    const closeConfirmModal = () => {
        confirmModal.classList.add('hidden');
    };

    confirmCancelBtn.addEventListener('click', closeConfirmModal);

    announcementTableBody.addEventListener('click', (e) => {
        const button = e.target.closest('button');
        if (!button) return;

        const row = button.closest('tr');
        const announcementId = row.dataset.id;
        const announcement = announcementsData.find(a => a.id == announcementId);

        if (button.classList.contains('delete-btn')) {
            const deleteUrl = `dashboard.php?page=pengumuman&action=delete_announcement&id=${announcementId}`;
            openConfirmModal(deleteUrl);
        } else if (button.classList.contains('edit-btn')) {
            openModal(`Edit Pengumuman: ${announcement.title}`);
            document.getElementById('announcement-id').value = announcement.id;
            document.getElementById('modal-title-input').value = announcement.title;
            document.getElementById('modal-content-input').value = announcement.content;
            document.getElementById('modal-status-select').value = announcement.status;
        }
    });
</script>
