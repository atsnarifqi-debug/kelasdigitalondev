<?php
// Pastikan user memiliki hak akses
if (!isset($_SESSION['admin_id']) || !in_array($_SESSION['admin_role'], ['Super Admin', 'Admin Keuangan'])) {
    include '403.php';
    exit();
}

// --- Mengambil Data Dinamis dari Database ---
$classes_result = $conn->query("SELECT id, name, (SELECT COUNT(*) FROM students WHERE class_id = classes.id) as student_count FROM classes ORDER BY name ASC");
$classes = [];
if ($classes_result) {
    while ($row = $classes_result->fetch_assoc()) {
        $classes[] = $row;
    }
}
?>

<main class="flex-1 p-6 md:p-8 overflow-y-auto">
    <div class="max-w-4xl mx-auto">
        <div class="bg-white p-6 rounded-xl shadow-md">
            <h2 class="text-xl font-semibold text-gray-800 mb-4">Kelola Kelas</h2>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                <!-- Kolom Tambah Kelas -->
                <div class="md:col-span-1">
                    <h3 class="text-lg font-medium text-gray-800 mb-2">Tambah Kelas Baru</h3>
                    <form method="POST" action="dashboard.php?page=kelola-kelas">
                        <input type="hidden" name="action" value="add_class">
                        <div class="space-y-3">
                            <div>
                                <label for="new-class-input" class="block text-sm font-medium text-gray-700">Nama Kelas</label>
                                <input id="new-class-input" name="class_name" type="text" class="mt-1 w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500" placeholder="Contoh: X Multimedia 2" required>
                            </div>
                            <button type="submit" class="w-full bg-blue-600 text-white font-semibold py-2 rounded-lg hover:bg-blue-700">
                                Tambahkan
                            </button>
                        </div>
                    </form>
                </div>

                <!-- Kolom Daftar Kelas -->
                <div class="md:col-span-2">
                     <h3 class="text-lg font-medium text-gray-800 mb-2">Daftar Kelas Saat Ini</h3>
                     <div class="overflow-x-auto border rounded-lg">
                        <table class="w-full text-left">
                            <thead>
                                <tr class="bg-gray-50">
                                    <th class="p-4 font-semibold text-gray-600">Nama Kelas</th>
                                    <th class="p-4 font-semibold text-gray-600">Jumlah Siswa</th>
                                    <th class="p-4 font-semibold text-gray-600 text-center">Aksi</th>
                                </tr>
                            </thead>
                            <tbody id="class-list-body">
                                <?php foreach ($classes as $class): ?>
                                <tr class="border-b hover:bg-gray-50" data-id="<?php echo $class['id']; ?>">
                                    <td class="p-4 font-medium"><?php echo htmlspecialchars($class['name']); ?></td>
                                    <td class="p-4"><?php echo $class['student_count']; ?></td>
                                    <td class="p-4 text-center">
                                        <button class="delete-btn text-gray-500 hover:text-red-600 p-1" title="Hapus"><i data-lucide="trash-2" class="w-4 h-4"></i></button>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                                <?php if (empty($classes)): ?>
                                    <tr>
                                        <td colspan="3" class="text-center p-4 text-gray-500">Belum ada kelas yang ditambahkan.</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>
<script>
    const classTableBody = document.getElementById('class-list-body');
    classTableBody.addEventListener('click', (e) => {
        const button = e.target.closest('button');
        if (!button || !button.classList.contains('delete-btn')) return;

        const row = button.closest('tr');
        const classId = row.dataset.id;
        const className = row.cells[0].textContent;
        
        if(confirm(`Apakah Anda yakin ingin menghapus kelas "${className}"? Siswa di kelas ini tidak akan terhapus, tetapi status kelasnya akan dikosongkan.`)) {
            window.location.href = `dashboard.php?page=kelola-kelas&action=delete_class&id=${classId}`;
        }
    });
</script>
