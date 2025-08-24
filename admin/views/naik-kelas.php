<?php
// Pastikan user memiliki hak akses
if (!isset($_SESSION['admin_id']) || !in_array($_SESSION['admin_role'], ['Super Admin', 'Admin Keuangan'])) {
    include '403.php';
    exit();
}

// --- Mengambil Data Dinamis dari Database ---
$classes_result = $conn->query("SELECT id, name FROM classes ORDER BY name ASC");
$classes = [];
if ($classes_result) {
    while ($row = $classes_result->fetch_assoc()) {
        $classes[] = $row;
    }
}
?>

<main class="flex-1 p-6 md:p-8 overflow-y-auto">
    <div class="max-w-2xl mx-auto">
        <div class="bg-white p-8 rounded-xl shadow-md">
            <h2 class="text-xl font-semibold text-gray-800 mb-6">Proses Kenaikan Kelas</h2>
            
            <?php if (isset($_GET['status']) && $_GET['status'] === 'success'): ?>
                <div class="bg-green-100 border-l-4 border-green-500 text-green-700 p-4 mb-6" role="alert">
                    <p>Proses kenaikan kelas berhasil dijalankan!</p>
                </div>
            <?php endif; ?>

            <form id="promote-form" method="POST" action="dashboard.php?page=naik-kelas" class="space-y-6">
                <input type="hidden" name="action" value="promote_class">
                <div>
                    <label for="from-class" class="block text-sm font-medium text-gray-700 mb-1">Dari Kelas</label>
                    <select id="from-class" name="from_class" class="w-full py-2 px-3 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500" required>
                        <option value="">-- Pilih Kelas Asal --</option>
                        <?php foreach ($classes as $class): ?>
                            <option value="<?php echo $class['id']; ?>"><?php echo htmlspecialchars($class['name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label for="to-class" class="block text-sm font-medium text-gray-700 mb-1">Ke Kelas</label>
                     <select id="to-class" name="to_class" class="w-full py-2 px-3 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500" required>
                        <option value="">-- Pilih Kelas Tujuan --</option>
                        <?php foreach ($classes as $class): ?>
                            <option value="<?php echo $class['id']; ?>"><?php echo htmlspecialchars($class['name']); ?></option>
                        <?php endforeach; ?>
                        <option value="lulus" class="font-bold text-red-600">Luluskan Siswa (Hapus Data)</option>
                     </select>
                </div>
                <div class="!mt-6 bg-yellow-50 border-l-4 border-yellow-400 p-4 rounded-r-lg">
                    <div class="flex">
                        <div class="flex-shrink-0">
                            <i data-lucide="alert-triangle" class="h-5 w-5 text-yellow-400"></i>
                        </div>
                        <div class="ml-3">
                            <p class="text-sm text-yellow-700">
                                **Perhatian:** Aksi ini akan memindahkan semua siswa dari kelas asal ke kelas tujuan. Jika Anda memilih "Luluskan Siswa", semua data siswa di kelas asal akan dihapus permanen.
                            </p>
                        </div>
                    </div>
                </div>
                <div class="flex justify-end pt-4">
                    <button type="submit" class="bg-teal-600 text-white font-semibold py-2 px-6 rounded-lg hover:bg-teal-700 flex items-center space-x-2">
                        <i data-lucide="chevrons-up" class="w-5 h-5"></i>
                        <span>Proses Naik Kelas</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</main>

<script>
    const promoteForm = document.getElementById('promote-form');
    const fromClassSelect = document.getElementById('from-class');
    const toClassSelect = document.getElementById('to-class');

    promoteForm.addEventListener('submit', (e) => {
        const fromClass = fromClassSelect.options[fromClassSelect.selectedIndex].text;
        const toClass = toClassSelect.options[toClassSelect.selectedIndex].text;

        if (fromClassSelect.value === toClassSelect.value) {
            e.preventDefault();
            alert('Kelas asal dan kelas tujuan tidak boleh sama.');
            return;
        }

        const confirmationMessage = (toClassSelect.value === 'lulus')
            ? `Apakah Anda yakin ingin MELULUSKAN dan MENGHAPUS semua siswa dari kelas "${fromClass}"? Aksi ini tidak dapat dibatalkan.`
            : `Apakah Anda yakin ingin memindahkan semua siswa dari kelas "${fromClass}" ke kelas "${toClass}"?`;
        
        if (!confirm(confirmationMessage)) {
            e.preventDefault();
        }
    });
</script>
