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

// Aksi Tambah & Edit Admin (via POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['form_type']) && $_POST['form_type'] === 'admin') {
    $admin_id = $_POST['admin_id'] ?? null;
    $name = $conn->real_escape_string($_POST['name']);
    $email = $conn->real_escape_string($_POST['email']);
    $role = $_POST['role'];
    $password = $_POST['password'];

    if ($admin_id) {
        // Logika UPDATE
        if (!empty($password)) {
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("UPDATE admins SET name = ?, email = ?, role = ?, password = ? WHERE id = ?");
            $stmt->bind_param("ssssi", $name, $email, $role, $hashed_password, $admin_id);
        } else {
            // Update tanpa mengubah password
            $stmt = $conn->prepare("UPDATE admins SET name = ?, email = ?, role = ? WHERE id = ?");
            $stmt->bind_param("sssi", $name, $email, $role, $admin_id);
        }
    } else {
        // Logika INSERT
        if (empty($password)) {
            // Password wajib diisi untuk admin baru
            header("Location: dashboard.php?page=pengaturan-admin&error=password_required");
            exit();
        }
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $conn->prepare("INSERT INTO admins (name, email, role, password) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("ssss", $name, $email, $role, $hashed_password);
    }
    $stmt->execute();
    $stmt->close();
    
    header("Location: dashboard.php?page=pengaturan-admin&status=success");
    exit();
}

// Aksi Hapus Admin (via GET)
if (isset($_GET['action']) && $_GET['action'] === 'delete_admin' && isset($_GET['id'])) {
    $admin_id_to_delete = (int)$_GET['id'];
    // Proteksi agar Super Admin utama (ID 1) dan diri sendiri tidak bisa dihapus
    if ($admin_id_to_delete !== 1 && $admin_id_to_delete !== $_SESSION['admin_id']) {
        $stmt = $conn->prepare("DELETE FROM admins WHERE id = ?");
        $stmt->bind_param("i", $admin_id_to_delete);
        $stmt->execute();
        $stmt->close();
    }
    header("Location: dashboard.php?page=pengaturan-admin&status=deleted");
    exit();
}

// --- Mengambil Data Dinamis dari Database ---
$admins_result = $conn->query("SELECT id, name, email, role FROM admins ORDER BY name ASC");
$admins = [];
if ($admins_result) {
    while ($row = $admins_result->fetch_assoc()) {
        $admins[] = $row;
    }
}
?>

<main class="flex-1 p-6 md:p-8 overflow-y-auto">
    <div class="max-w-7xl mx-auto">
        <div class="bg-white p-6 rounded-xl shadow-md">
            <div class="flex justify-between items-center mb-4">
                <h2 class="text-xl font-semibold text-gray-800">Daftar Pengguna Admin</h2>
                <button id="add-admin-btn" class="bg-blue-600 text-white font-semibold py-2 px-4 rounded-lg hover:bg-blue-700 flex items-center space-x-2">
                    <i data-lucide="plus" class="w-5 h-5"></i>
                    <span>Tambah Admin</span>
                </button>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left">
                    <thead>
                        <tr class="bg-gray-50 border-b">
                            <th class="p-4 font-semibold text-gray-600">Nama Lengkap</th>
                            <th class="p-4 font-semibold text-gray-600">Email</th>
                            <th class="p-4 font-semibold text-gray-600">Role</th>
                            <th class="p-4 font-semibold text-gray-600 text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody id="admin-table-body">
                        <?php foreach ($admins as $admin): ?>
                        <tr class="border-b hover:bg-gray-50" data-id="<?php echo $admin['id']; ?>">
                            <td class="p-4 font-medium"><?php echo htmlspecialchars($admin['name']); ?></td>
                            <td class="p-4"><?php echo htmlspecialchars($admin['email']); ?></td>
                            <td class="p-4">
                                <?php 
                                $role_color = 'bg-gray-100 text-gray-800';
                                if ($admin['role'] === 'Super Admin') $role_color = 'bg-red-100 text-red-800';
                                if ($admin['role'] === 'Admin Website') $role_color = 'bg-blue-100 text-blue-800';
                                if ($admin['role'] === 'Admin Keuangan') $role_color = 'bg-green-100 text-green-800';
                                ?>
                                <span class="inline-flex items-center px-2 py-1 text-xs <?php echo $role_color; ?> rounded-full font-medium">
                                    <?php echo htmlspecialchars($admin['role']); ?>
                                </span>
                            </td>
                            <td class="p-4 flex space-x-2 justify-center">
                                <?php if ($admin['id'] === 1 || $admin['id'] === $_SESSION['admin_id']): // Disable actions for main super admin and self ?>
                                    <button class="text-gray-300 p-1 cursor-not-allowed" disabled><i data-lucide="edit" class="w-4 h-4"></i></button>
                                    <button class="text-gray-300 p-1 cursor-not-allowed" disabled><i data-lucide="trash-2" class="w-4 h-4"></i></button>
                                <?php else: ?>
                                    <button class="edit-btn text-gray-500 hover:text-blue-600 p-1"><i data-lucide="edit" class="w-4 h-4"></i></button>
                                    <button class="delete-btn text-gray-500 hover:text-red-600 p-1"><i data-lucide="trash-2" class="w-4 h-4"></i></button>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</main>

<!-- Modal Tambah/Edit Admin -->
<div id="admin-modal" class="fixed inset-0 bg-black bg-opacity-50 z-40 hidden flex items-center justify-center p-4">
    <div class="bg-white p-8 rounded-xl shadow-xl w-full max-w-lg">
        <h2 id="modal-title" class="text-xl font-semibold text-gray-800 mb-6">Tambah Admin Baru</h2>
        <form id="admin-form" method="POST" action="dashboard.php?page=pengaturan-admin" class="space-y-4">
            <input type="hidden" name="form_type" value="admin">
            <input type="hidden" id="admin-id" name="admin_id">
            <div>
                <label for="modal-admin-name" class="block text-sm font-medium text-gray-700 mb-1">Nama Lengkap</label>
                <input type="text" id="modal-admin-name" name="name" class="w-full px-3 py-2 border border-gray-300 rounded-lg" required>
            </div>
            <div>
                <label for="modal-admin-email" class="block text-sm font-medium text-gray-700 mb-1">Email</label>
                <input type="email" id="modal-admin-email" name="email" class="w-full px-3 py-2 border border-gray-300 rounded-lg" required>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label for="modal-admin-password" class="block text-sm font-medium text-gray-700 mb-1">Password</label>
                    <input type="password" id="modal-admin-password" name="password" class="w-full px-3 py-2 border border-gray-300 rounded-lg">
                    <p class="text-xs text-gray-500 mt-1">Kosongkan jika tidak ingin mengubah.</p>
                </div>
                <div>
                    <label for="modal-admin-role" class="block text-sm font-medium text-gray-700 mb-1">Role</label>
                    <select id="modal-admin-role" name="role" class="w-full py-2 px-3 border border-gray-300 rounded-lg">
                        <option>Super Admin</option>
                        <option>Admin Keuangan</option>
                        <option>Admin Website</option>
                    </select>
                </div>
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
        <h3 class="text-lg leading-6 font-medium text-gray-900 mt-4">Hapus Admin</h3>
        <p class="mt-2 text-sm text-gray-500">Apakah Anda yakin ingin menghapus admin ini? Aksi ini tidak dapat dibatalkan.</p>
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
    const adminsData = <?php echo json_encode($admins); ?>;
    const addAdminBtn = document.getElementById('add-admin-btn');
    const adminModal = document.getElementById('admin-modal');
    const modalCancelBtn = document.getElementById('modal-cancel-btn');
    const modalTitle = document.getElementById('modal-title');
    const adminForm = document.getElementById('admin-form');
    const adminTableBody = document.getElementById('admin-table-body');
    
    const confirmModal = document.getElementById('confirm-modal');
    const confirmCancelBtn = document.getElementById('confirm-cancel-btn');
    const confirmDeleteLink = document.getElementById('confirm-delete-link');
    
    let onConfirmAction = null;

    const openAdminModal = (title) => {
        modalTitle.textContent = title;
        adminModal.classList.remove('hidden');
    };
    const closeAdminModal = () => {
        adminModal.classList.add('hidden');
        adminForm.reset();
        document.getElementById('admin-id').value = '';
    };

    addAdminBtn.addEventListener('click', () => openAdminModal('Tambah Admin Baru'));
    modalCancelBtn.addEventListener('click', closeAdminModal);
    
    const openConfirmModal = (deleteUrl) => {
        confirmDeleteLink.href = deleteUrl;
        confirmModal.classList.remove('hidden');
    };
    const closeConfirmModal = () => {
        confirmModal.classList.add('hidden');
    };

    confirmCancelBtn.addEventListener('click', closeConfirmModal);

    adminTableBody.addEventListener('click', (e) => {
        const button = e.target.closest('button');
        if (!button || button.disabled) return;

        const row = button.closest('tr');
        const adminId = row.dataset.id;
        const admin = adminsData.find(a => a.id == adminId);

        if (button.classList.contains('edit-btn')) {
            openAdminModal(`Edit Admin: ${admin.name}`);
            document.getElementById('admin-id').value = admin.id;
            document.getElementById('modal-admin-name').value = admin.name;
            document.getElementById('modal-admin-email').value = admin.email;
            document.getElementById('modal-admin-role').value = admin.role;
        } else if (button.classList.contains('delete-btn')) {
            const deleteUrl = `dashboard.php?page=pengaturan-admin&action=delete_admin&id=${adminId}`;
            openConfirmModal(deleteUrl);
        }
    });
</script>
