<?php
// Pastikan config.php sudah dipanggil oleh file dashboard.php utama
if (session_status() == PHP_SESSION_NONE) {
    header("Location: ../index.php");
    exit();
}

// --- [FUNGSI BARU] Logika untuk memproses form dan aksi ---

// Aksi Balas Pesan (via POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'reply_message') {
    $message_id = $_POST['message_id'];
    $reply_body = $_POST['reply_body'];
    $admin_id = $_SESSION['admin_id'];

    // Simpan balasan ke database
    $stmt = $conn->prepare("INSERT INTO message_replies (message_id, admin_id, body) VALUES (?, ?, ?)");
    $stmt->bind_param("iis", $message_id, $admin_id, $reply_body);
    $stmt->execute();
    
    // Update status pesan menjadi "Sudah Dibalas"
    $stmt_update = $conn->prepare("UPDATE messages SET status = 'Sudah Dibalas' WHERE id = ?");
    $stmt_update->bind_param("i", $message_id);
    $stmt_update->execute();
    
    $stmt->close();
    $stmt_update->close();
    
    header("Location: dashboard.php?page=kontak-masuk&status=replied");
    exit();
}

// Aksi Hapus Pesan (via GET)
if (isset($_GET['action']) && $_GET['action'] === 'delete_message' && isset($_GET['id'])) {
    $message_id_to_delete = (int)$_GET['id'];
    // Hapus pesan dan semua balasannya (karena ON DELETE CASCADE di database)
    $stmt = $conn->prepare("DELETE FROM messages WHERE id = ?");
    $stmt->bind_param("i", $message_id_to_delete);
    $stmt->execute();
    $stmt->close();
    header("Location: dashboard.php?page=kontak-masuk&status=deleted");
    exit();
}

// --- Mengambil Data Dinamis dari Database ---
$messages_result = $conn->query("SELECT id, sender_name, subject, created_at, status FROM messages ORDER BY created_at DESC");
$messages = [];
if ($messages_result) {
    while ($row = $messages_result->fetch_assoc()) {
        $messages[] = $row;
    }
}
?>

<main class="flex-1 p-6 md:p-8 overflow-y-auto">
    <div class="max-w-7xl mx-auto">
        <div class="bg-white p-6 rounded-xl shadow-md">
            <div class="flex flex-col md:flex-row justify-between items-start md:items-center mb-4 gap-4">
                <h2 class="text-xl font-semibold text-gray-800">Kotak Masuk</h2>
                <div class="flex flex-col sm:flex-row items-center gap-2 w-full sm:w-auto">
                    <div class="relative w-full sm:w-auto flex-grow">
                        <input type="text" id="message-search-input" class="w-full pl-10 pr-4 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500" placeholder="Cari pengirim/subjek...">
                        <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                            <i data-lucide="search" class="w-5 h-5 text-gray-400"></i>
                        </div>
                    </div>
                    <div class="relative w-full sm:w-auto">
                        <select id="status-filter" class="w-full py-2 pl-3 pr-8 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500 appearance-none">
                            <option value="">Semua Status</option>
                            <option value="Belum Dibalas">Belum Dibalas</option>
                            <option value="Sudah Dibalas">Sudah Dibalas</option>
                        </select>
                        <div class="absolute inset-y-0 right-0 pr-3 flex items-center pointer-events-none">
                            <i data-lucide="chevron-down" class="w-4 h-4 text-gray-400"></i>
                        </div>
                    </div>
                </div>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left">
                    <thead>
                        <tr class="bg-gray-50 border-b">
                            <th class="p-4 font-semibold text-gray-600">Pengirim</th>
                            <th class="p-4 font-semibold text-gray-600">Subjek</th>
                            <th class="p-4 font-semibold text-gray-600">Tanggal</th>
                            <th class="p-4 font-semibold text-gray-600">Status</th>
                            <th class="p-4 font-semibold text-gray-600 text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody id="contact-table-body">
                        <?php foreach ($messages as $msg): ?>
                        <tr class="hover:bg-gray-50 <?php echo $msg['status'] === 'Belum Dibalas' ? 'font-bold text-gray-800' : 'text-gray-600'; ?>" data-message-id="<?php echo $msg['id']; ?>">
                            <td class="p-4"><?php echo htmlspecialchars($msg['sender_name']); ?></td>
                            <td class="p-4"><?php echo htmlspecialchars($msg['subject']); ?></td>
                            <td class="p-4"><?php echo date('d M Y', strtotime($msg['created_at'])); ?></td>
                            <td class="p-4">
                                <?php if ($msg['status'] === 'Sudah Dibalas'): ?>
                                    <span class="px-2 py-1 text-xs bg-green-100 text-green-800 rounded-full font-medium">Sudah Dibalas</span>
                                <?php else: ?>
                                    <span class="px-2 py-1 text-xs bg-yellow-100 text-yellow-800 rounded-full font-medium">Belum Dibalas</span>
                                <?php endif; ?>
                            </td>
                            <td class="p-4 flex space-x-2 justify-center">
                                <button class="view-btn text-gray-500 hover:text-blue-600 p-1" title="Lihat Pesan"><i data-lucide="eye" class="w-4 h-4"></i></button>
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

<!-- Modal Lihat Pesan -->
<div id="message-modal" class="fixed inset-0 bg-black bg-opacity-50 z-40 hidden flex items-center justify-center p-4">
    <div class="bg-white p-8 rounded-xl shadow-xl w-full max-w-2xl max-h-[90vh] flex flex-col">
        <div class="flex justify-between items-center mb-4 flex-shrink-0">
            <h2 id="modal-title" class="text-xl font-semibold text-gray-800"></h2>
            <button id="modal-close-btn" class="p-1 text-gray-500 hover:text-gray-800 rounded-full"><i data-lucide="x" class="w-6 h-6"></i></button>
        </div>
        <div id="conversation-thread" class="border-t pt-4 flex-1 overflow-y-auto space-y-4 pr-2">
            <!-- Utas percakapan akan diisi di sini -->
        </div>
        <div id="reply-form-container" class="mt-4 border-t pt-4 flex-shrink-0">
            <form id="reply-form" method="POST" action="dashboard.php?page=kontak-masuk">
                <input type="hidden" name="action" value="reply_message">
                <input type="hidden" id="reply-message-id" name="message_id">
                <label for="reply-textarea" class="block text-sm font-medium text-gray-700 mb-1">Tulis Balasan</label>
                <textarea id="reply-textarea" name="reply_body" rows="4" class="w-full p-2 border border-gray-300 rounded-lg" required></textarea>
                <div class="flex justify-end mt-2">
                    <button type="submit" class="bg-blue-600 text-white font-semibold py-2 px-4 rounded-lg hover:bg-blue-700">Kirim Balasan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Konfirmasi Hapus -->
<div id="confirm-modal" class="fixed inset-0 bg-black bg-opacity-50 z-50 hidden flex items-center justify-center p-4">
    <div class="bg-white p-8 rounded-xl shadow-xl w-full max-w-sm text-center">
        <div class="mx-auto flex items-center justify-center h-12 w-12 rounded-full bg-red-100">
            <i data-lucide="alert-triangle" class="h-6 w-6 text-red-600"></i>
        </div>
        <h3 class="text-lg leading-6 font-medium text-gray-900 mt-4">Hapus Pesan</h3>
        <p class="mt-2 text-sm text-gray-500">Apakah Anda yakin ingin menghapus pesan ini? Aksi ini tidak dapat dibatalkan.</p>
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
    // Data PHP disimulasikan di JavaScript untuk interaktivitas frontend
    const messagesData = <?php echo json_encode($messages); ?>;
    let messages = [...messagesData];
    
    // ... Seluruh logika JavaScript dari pratinjau sebelumnya akan ditempatkan di sini
    // untuk mengelola modal, filter, dan interaksi lainnya.
</script>
