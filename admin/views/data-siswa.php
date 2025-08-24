<?php
// Pastikan config.php sudah dipanggil dan user memiliki hak akses
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
if (!isset($_SESSION['admin_id']) || !in_array($_SESSION['admin_role'], ['Super Admin', 'Admin Keuangan'])) {
    include '403.php'; // Halaman akses ditolak
    exit();
}

// --- [FUNGSI BARU] Logika untuk memproses form dan aksi ---

// Aksi Tambah & Edit Siswa (via POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['form_type']) && $_POST['form_type'] === 'student') {
    $student_id = $_POST['student_id'] ?? null;
    $nis = $conn->real_escape_string($_POST['nis']);
    $name = $conn->real_escape_string($_POST['name']);
    $class_id = (int)$_POST['class_id'];
    $gender = $_POST['gender'];
    $dob = $_POST['dob'];
    $entry_year = (int)$_POST['entry_year'];
    $father_name = $conn->real_escape_string($_POST['father_name']);
    $mother_name = $conn->real_escape_string($_POST['mother_name']);

    if ($student_id) {
        // Logika UPDATE
        $stmt = $conn->prepare("UPDATE students SET nis = ?, name = ?, class_id = ?, gender = ?, dob = ?, entry_year = ?, father_name = ?, mother_name = ? WHERE id = ?");
        $stmt->bind_param("ssisissii", $nis, $name, $class_id, $gender, $dob, $entry_year, $father_name, $mother_name, $student_id);
    } else {
        // Logika INSERT
        $stmt = $conn->prepare("INSERT INTO students (nis, name, class_id, gender, dob, entry_year, father_name, mother_name) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("ssisissi", $nis, $name, $class_id, $gender, $dob, $entry_year, $father_name, $mother_name);
    }
    $stmt->execute();
    $stmt->close();
    
    header("Location: dashboard.php?page=data-siswa&status=success");
    exit();
}

// Aksi Hapus Siswa (via GET)
if (isset($_GET['action']) && $_GET['action'] === 'delete_student' && isset($_GET['id'])) {
    $student_id_to_delete = (int)$_GET['id'];
    $stmt = $conn->prepare("DELETE FROM students WHERE id = ?");
    $stmt->bind_param("i", $student_id_to_delete);
    $stmt->execute();
    $stmt->close();
    header("Location: dashboard.php?page=data-siswa&status=deleted");
    exit();
}

// --- Mengambil Data Dinamis dari Database ---
$classes_result = $conn->query("SELECT id, name FROM classes ORDER BY name ASC");
$classes = [];
if ($classes_result) {
    while($row = $classes_result->fetch_assoc()) {
        $classes[] = $row;
    }
}

$students_result = $conn->query("SELECT s.id, s.nis, s.name, s.class_id, c.name as class_name, s.dob, s.entry_year, s.father_name, s.mother_name, s.gender FROM students s LEFT JOIN classes c ON s.class_id = c.id ORDER BY s.name ASC");
$students = [];
if ($students_result) {
    while($row = $students_result->fetch_assoc()) {
        $students[] = $row;
    }
}
?>

<main class="flex-1 p-6 md:p-8 overflow-y-auto">
    <div class="max-w-7xl mx-auto">
        <div class="bg-white p-6 rounded-xl shadow-md">
            <div class="flex flex-col md:flex-row justify-between items-start md:items-center mb-4 gap-4">
                <h2 class="text-xl font-semibold text-gray-800">Daftar Siswa</h2>
                <div class="flex flex-col sm:flex-row items-center gap-2 w-full sm:w-auto">
                    <div class="relative w-full sm:w-auto flex-grow">
                        <input type="text" id="student-search-input" class="w-full pl-10 pr-4 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500" placeholder="Cari siswa...">
                        <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                            <i data-lucide="search" class="w-5 h-5 text-gray-400"></i>
                        </div>
                    </div>
                    <div class="relative w-full sm:w-auto">
                        <select id="class-filter" class="w-full py-2 pl-3 pr-8 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500 appearance-none">
                            <option value="">Semua Kelas</option>
                            <?php foreach ($classes as $class): ?>
                                <option value="<?php echo htmlspecialchars($class['name']); ?>"><?php echo htmlspecialchars($class['name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                        <div class="absolute inset-y-0 right-0 pr-3 flex items-center pointer-events-none">
                            <i data-lucide="chevron-down" class="w-4 h-4 text-gray-400"></i>
                        </div>
                    </div>
                    <div class="flex items-center space-x-2 w-full sm:w-auto justify-end">
                        <button id="manage-class-btn" title="Kelola Kelas" class="p-2 bg-gray-200 text-gray-800 rounded-lg hover:bg-gray-300">
                            <i data-lucide="archive" class="w-5 h-5"></i>
                        </button>
                        <button id="promote-class-btn" title="Naik Kelas" class="p-2 bg-gray-200 text-gray-800 rounded-lg hover:bg-gray-300">
                            <i data-lucide="chevrons-up" class="w-5 h-5"></i>
                        </button>
                        <div class="relative inline-flex">
                            <button id="add-student-btn" class="bg-blue-600 text-white font-semibold py-2 pl-4 pr-3 rounded-l-lg hover:bg-blue-700 flex items-center space-x-2">
                                <i data-lucide="plus" class="w-5 h-5"></i>
                                <span>Tambah</span>
                            </button>
                            <button id="add-options-toggle" class="bg-blue-700 text-white p-2 rounded-r-lg hover:bg-blue-800">
                                <i data-lucide="chevron-down" class="w-5 h-5"></i>
                            </button>
                            <div id="add-options-menu" class="hidden absolute right-0 mt-12 w-48 bg-white rounded-md shadow-lg z-10">
                                <a href="#" id="import-student-link" class="flex items-center px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">
                                    <i data-lucide="upload" class="w-4 h-4 mr-2"></i>
                                    Import Siswa
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left">
                    <thead>
                        <tr class="bg-gray-50 border-b">
                            <th class="p-4 font-semibold text-gray-600">Siswa</th>
                            <th class="p-4 font-semibold text-gray-600">Kelas</th>
                            <th class="p-4 font-semibold text-gray-600">Info Akademik</th>
                            <th class="p-4 font-semibold text-gray-600 text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody id="student-table-body">
                        <?php foreach ($students as $student): ?>
                        <tr class="border-b hover:bg-gray-50" data-student-id="<?php echo $student['id']; ?>">
                            <td class="p-4">
                                <div class="font-medium text-gray-800"><?php echo htmlspecialchars($student['name']); ?></div>
                                <div class="text-sm text-gray-500">NIS: <?php echo htmlspecialchars($student['nis']); ?></div>
                            </td>
                            <td class="p-4"><?php echo htmlspecialchars($student['class_name'] ?? 'N/A'); ?></td>
                            <td class="p-4">
                                <div class="text-sm text-gray-800">Lahir: <?php echo $student['dob'] ? date('d M Y', strtotime($student['dob'])) : '-'; ?></div>
                                <div class="text-sm text-gray-500">Masuk: <?php echo htmlspecialchars($student['entry_year']); ?></div>
                            </td>
                            <td class="p-4 flex space-x-2 justify-center">
                                <button class="edit-btn text-gray-500 hover:text-blue-600 p-1"><i data-lucide="edit" class="w-4 h-4"></i></button>
                                <button class="delete-btn text-gray-500 hover:text-red-600 p-1"><i data-lucide="trash-2" class="w-4 h-4"></i></button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</main>

<!-- Modal Tambah/Edit Siswa -->
<div id="student-modal" class="fixed inset-0 bg-black bg-opacity-50 z-40 hidden flex items-center justify-center p-4">
    <div class="bg-white p-8 rounded-xl shadow-xl w-full max-w-2xl max-h-[90vh] flex flex-col">
        <h2 id="modal-title" class="text-xl font-semibold text-gray-800 mb-6 flex-shrink-0">Tambah Siswa Baru</h2>
        <form id="student-form" method="POST" action="dashboard.php?page=data-siswa" class="space-y-6 overflow-y-auto pr-2 flex-1">
            <input type="hidden" name="form_type" value="student">
            <input type="hidden" id="student-id" name="student_id">
            
            <!-- Data Diri Siswa -->
            <div class="border p-4 rounded-lg">
                <h3 class="text-lg font-medium mb-4 text-gray-700">Data Diri Siswa</h3>
                <div class="space-y-4">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label for="modal-student-nis" class="block text-sm font-medium text-gray-700 mb-1">NIS</label>
                            <input type="text" id="modal-student-nis" name="nis" class="w-full px-3 py-2 border border-gray-300 rounded-lg" required>
                        </div>
                        <div>
                            <label for="modal-student-name" class="block text-sm font-medium text-gray-700 mb-1">Nama Lengkap</label>
                            <input type="text" id="modal-student-name" name="name" class="w-full px-3 py-2 border border-gray-300 rounded-lg" required>
                        </div>
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label for="modal-student-dob" class="block text-sm font-medium text-gray-700 mb-1">Tanggal Lahir</label>
                            <input type="date" id="modal-student-dob" name="dob" class="w-full px-3 py-2 border border-gray-300 rounded-lg">
                        </div>
                        <div>
                            <label for="modal-student-gender" class="block text-sm font-medium text-gray-700 mb-1">Jenis Kelamin</label>
                            <select id="modal-student-gender" name="gender" class="w-full py-2 px-3 border border-gray-300 rounded-lg">
                                <option>Laki-laki</option>
                                <option>Perempuan</option>
                            </select>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Data Akademik & Orang Tua -->
            <div class="border p-4 rounded-lg">
                <h3 class="text-lg font-medium mb-4 text-gray-700">Data Akademik & Orang Tua</h3>
                <div class="space-y-4">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label for="modal-student-class" class="block text-sm font-medium text-gray-700 mb-1">Kelas</label>
                            <select id="modal-student-class" name="class_id" class="w-full py-2 px-3 border border-gray-300 rounded-lg">
                                <?php foreach ($classes as $class): ?>
                                    <option value="<?php echo $class['id']; ?>"><?php echo htmlspecialchars($class['name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div>
                            <label for="modal-entry-year" class="block text-sm font-medium text-gray-700 mb-1">Tahun Masuk</label>
                            <input type="number" id="modal-entry-year" name="entry_year" class="w-full px-3 py-2 border border-gray-300 rounded-lg" placeholder="Contoh: 2023">
                        </div>
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label for="modal-father-name" class="block text-sm font-medium text-gray-700 mb-1">Nama Ayah</label>
                            <input type="text" id="modal-father-name" name="father_name" class="w-full px-3 py-2 border border-gray-300 rounded-lg">
                        </div>
                        <div>
                            <label for="modal-mother-name" class="block text-sm font-medium text-gray-700 mb-1">Nama Ibu</label>
                            <input type="text" id="modal-mother-name" name="mother_name" class="w-full px-3 py-2 border border-gray-300 rounded-lg">
                        </div>
                    </div>
                </div>
            </div>
        </form>
         <div class="flex justify-end pt-4 space-x-3 border-t mt-6 flex-shrink-0">
            <button type="button" id="modal-cancel-btn" class="bg-gray-200 text-gray-800 font-semibold py-2 px-4 rounded-lg hover:bg-gray-300">Batal</button>
            <button type="submit" form="student-form" class="bg-blue-600 text-white font-semibold py-2 px-4 rounded-lg hover:bg-blue-700">Simpan</button>
        </div>
    </div>
</div>
<!-- Dan modal lainnya... -->

<script>
    const studentsData = <?php echo json_encode($students); ?>;
    const classesData = <?php echo json_encode($classes); ?>;
    
    const studentTableBody = document.getElementById('student-table-body');
    const addStudentBtn = document.getElementById('add-student-btn');
    const studentModal = document.getElementById('student-modal');
    const modalTitle = document.getElementById('modal-title');
    const studentForm = document.getElementById('student-form');
    const modalCancelBtn = document.getElementById('modal-cancel-btn');
    const studentSearchInput = document.getElementById('student-search-input');
    const classFilter = document.getElementById('class-filter');
    const addOptionsToggle = document.getElementById('add-options-toggle');
    const addOptionsMenu = document.getElementById('add-options-menu');
    const importStudentLink = document.getElementById('import-student-link');
    const manageClassBtn = document.getElementById('manage-class-btn');
    const promoteClassBtn = document.getElementById('promote-class-btn');
    
    let editingRow = null;

    const openStudentModal = (title) => {
        modalTitle.textContent = title;
        studentModal.classList.remove('hidden');
    };

    const closeStudentModal = () => {
        studentModal.classList.add('hidden');
        studentForm.reset();
        document.getElementById('student-id').value = '';
        editingRow = null;
    };

    addStudentBtn.addEventListener('click', () => openStudentModal('Tambah Siswa Baru'));
    modalCancelBtn.addEventListener('click', closeStudentModal);
    
    studentTableBody.addEventListener('click', (e) => {
        const button = e.target.closest('button');
        if (!button) return;

        const row = button.closest('tr');
        const studentId = row.dataset.studentId;
        const student = studentsData.find(s => s.id == studentId);

        if (button.classList.contains('edit-btn')) {
            openStudentModal(`Edit Data Siswa: ${student.name}`);
            document.getElementById('student-id').value = student.id;
            document.getElementById('modal-student-nis').value = student.nis;
            document.getElementById('modal-student-name').value = student.name;
            document.getElementById('modal-student-class').value = student.class_id;
            document.getElementById('modal-student-gender').value = student.gender;
            document.getElementById('modal-entry-year').value = student.entry_year;
            document.getElementById('modal-student-dob').value = student.dob;
            document.getElementById('modal-father-name').value = student.father_name;
            document.getElementById('modal-mother-name').value = student.mother_name;
            editingRow = row;
        } else if (button.classList.contains('delete-btn')) {
            if(confirm(`Apakah Anda yakin ingin menghapus siswa "${student.name}"?`)) {
                window.location.href = `dashboard.php?page=data-siswa&action=delete_student&id=${studentId}`;
            }
        }
    });

    const filterTable = () => {
        const searchTerm = studentSearchInput.value.toLowerCase();
        const selectedClass = classFilter.value;
        const rows = studentTableBody.querySelectorAll('tr');

        rows.forEach(row => {
            const name = row.cells[0].textContent.toLowerCase();
            const studentClass = row.cells[1].textContent;
            
            const matchesSearch = name.includes(searchTerm);
            const matchesClass = selectedClass === "" || studentClass === selectedClass;

            if (matchesSearch && matchesClass) {
                row.style.display = '';
            } else {
                row.style.display = 'none';
            }
        });
    };

    studentSearchInput.addEventListener('input', filterTable);
    classFilter.addEventListener('change', filterTable);

    addOptionsToggle.addEventListener('click', (e) => {
        e.stopPropagation();
        addOptionsMenu.classList.toggle('hidden');
    });

    document.addEventListener('click', (e) => {
        if (!addOptionsToggle.contains(e.target)) {
            addOptionsMenu.classList.add('hidden');
        }
    });

    if(manageClassBtn) manageClassBtn.addEventListener('click', () => {
        window.location.href = 'dashboard.php?page=kelola-kelas';
    });
    if(promoteClassBtn) promoteClassBtn.addEventListener('click', () => {
        window.location.href = 'dashboard.php?page=naik-kelas';
    });
    if(importStudentLink) importStudentLink.addEventListener('click', (e) => {
        e.preventDefault();
        window.location.href = 'dashboard.php?page=import-siswa';
    });
</script>
