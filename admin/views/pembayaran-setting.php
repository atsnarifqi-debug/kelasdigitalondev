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

// Aksi Tambah & Edit Jenis Pembayaran (via POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['form_type']) && $_POST['form_type'] === 'payment_type') {
    $type_id = $_POST['type_id'] ?? null;
    $name = $conn->real_escape_string($_POST['name']);
    $type = $_POST['type'];
    $default_amount = (float)$_POST['default_amount'];
    $academic_year_id = (int)$_POST['academic_year_id'];
    $can_installment = isset($_POST['can_installment']) ? 1 : 0;
    $applicable_classes = $_POST['applicable_classes'] ?? [];

    if ($type_id) {
        // Logika UPDATE
        $stmt = $conn->prepare("UPDATE payment_types SET name = ?, type = ?, default_amount = ?, can_installment = ?, academic_year_id = ? WHERE id = ?");
        $stmt->bind_param("ssdiii", $name, $type, $default_amount, $can_installment, $academic_year_id, $type_id);
        $stmt->execute();
        // Hapus applicability lama dan masukkan yang baru
        $conn->query("DELETE FROM payment_class_applicability WHERE payment_type_id = $type_id");
    } else {
        // Logika INSERT
        $stmt = $conn->prepare("INSERT INTO payment_types (name, type, default_amount, can_installment, academic_year_id) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("ssdii", $name, $type, $default_amount, $can_installment, $academic_year_id);
        $stmt->execute();
        $type_id = $conn->insert_id;
    }
    $stmt->close();

    // Masukkan applicability kelas
    if (!empty($applicable_classes)) {
        $stmt_class = $conn->prepare("INSERT INTO payment_class_applicability (payment_type_id, class_level) VALUES (?, ?)");
        foreach ($applicable_classes as $class_name) {
            $stmt_class->bind_param("is", $type_id, $class_name);
            $stmt_class->execute();
        }
        $stmt_class->close();
    }
    
    header("Location: dashboard.php?page=pembayaran-setting&status=success");
    exit();
}

// Aksi Hapus Jenis Pembayaran (via GET)
if (isset($_GET['action']) && $_GET['action'] === 'delete_payment_type' && isset($_GET['id'])) {
    $type_id_to_delete = (int)$_GET['id'];
    $stmt = $conn->prepare("DELETE FROM payment_types WHERE id = ?");
    $stmt->bind_param("i", $type_id_to_delete);
    $stmt->execute();
    $stmt->close();
    header("Location: dashboard.php?page=pembayaran-setting&status=deleted");
    exit();
}


// --- Mengambil Data Dinamis dari Database ---

// 1. Ambil tahun ajaran yang aktif
$active_year_id = 1; // Default
$active_year_result = $conn->query("SELECT id FROM academic_years WHERE is_active = 1 LIMIT 1");
if ($active_year_result && $active_year_result->num_rows > 0) {
    $active_year_id = $active_year_result->fetch_assoc()['id'];
}

// 2. Ambil jenis pembayaran HANYA untuk tahun ajaran yang aktif
$stmt = $conn->prepare("SELECT pt.*, ay.year_name FROM payment_types pt LEFT JOIN academic_years ay ON pt.academic_year_id = ay.id WHERE pt.academic_year_id = ? ORDER BY pt.name ASC");
$stmt->bind_param("i", $active_year_id);
$stmt->execute();
$payment_types_result = $stmt->get_result();
$paymentTypes = [];
if ($payment_types_result) {
    while($row = $payment_types_result->fetch_assoc()) {
        $applicability_result = $conn->query("SELECT class_level FROM payment_class_applicability WHERE payment_type_id = " . $row['id']);
        $classes_applied = [];
        while($class_row = $applicability_result->fetch_assoc()){
            $classes_applied[] = $class_row['class_level'];
        }
        $row['applicableClasses'] = $classes_applied;
        $paymentTypes[] = $row;
    }
}
$stmt->close();

// 3. Ambil semua tahun ajaran untuk tab "Tahun Ajaran"
$academic_years_result = $conn->query("SELECT * FROM academic_years ORDER BY year_name DESC");
$academicYears = [];
if ($academic_years_result) {
    while ($row = $academic_years_result->fetch_assoc()) {
        $academicYears[] = $row;
    }
}

// 4. Mengambil semua NAMA KELAS untuk modal
$classes_result = $conn->query("SELECT name FROM classes ORDER BY name ASC");
$all_class_names = [];
if ($classes_result) {
    while($row = $classes_result->fetch_assoc()) {
        $all_class_names[] = $row['name'];
    }
}
?>

<main class="flex-1 p-6 md:p-8 overflow-y-auto">
    <div class="max-w-7xl mx-auto">
        <div>
            <div class="border-b border-gray-200">
                <nav id="tabs" class="-mb-px flex space-x-6" aria-label="Tabs">
                    <button data-tab="payment-types" class="tab-btn shrink-0 border-b-2 font-semibold px-1 py-4 text-sm">
                        Jenis Pembayaran
                    </button>
                    <button data-tab="academic-years" class="tab-btn shrink-0 border-b-2 font-medium px-1 py-4 text-sm">
                        Tahun Ajaran
                    </button>
                </nav>
            </div>

            <div class="mt-6">
                <div id="tab-content-payment-types" class="tab-content">
                     <div class="bg-white p-6 rounded-xl shadow-md">
                        <div class="flex justify-between items-center mb-4">
                            <h2 class="text-xl font-semibold text-gray-800">Daftar Jenis Pembayaran</h2>
                            <button id="add-payment-type-btn" class="bg-blue-600 text-white font-semibold py-2 px-4 rounded-lg hover:bg-blue-700 flex items-center space-x-2">
                                <i data-lucide="plus" class="w-5 h-5"></i>
                                <span>Tambah</span>
                            </button>
                        </div>
                        <div class="overflow-x-auto">
                            <table class="w-full text-left">
                                <thead>
                                    <tr class="bg-gray-50 border-b">
                                        <th class="p-4 font-semibold text-gray-600">Nama Pembayaran</th>
                                        <th class="p-4 font-semibold text-gray-600">Jumlah Default</th>
                                        <th class="p-4 font-semibold text-gray-600">Berlaku untuk Kelas</th>
                                        <th class="p-4 font-semibold text-gray-600 text-center">Bisa Dicicil?</th>
                                        <th class="p-4 font-semibold text-gray-600 text-center">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody id="payment-types-table-body">
                                    <!-- Data diisi oleh JavaScript -->
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <div id="tab-content-academic-years" class="tab-content hidden">
                    <div class="bg-white p-6 rounded-xl shadow-md max-w-md mx-auto">
                        <h2 class="text-xl font-semibold text-gray-800 mb-4">Pengaturan Tahun Ajaran</h2>
                        <ul id="academic-year-list" class="space-y-2 mb-4">
                            <!-- Data diisi oleh JavaScript -->
                        </ul>
                        <form method="POST" action="dashboard.php?page=pembayaran-setting&action=add_academic_year" class="flex space-x-2">
                            <input name="year_name" type="text" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500" placeholder="Contoh: 2025/2026" required>
                            <button type="submit" class="bg-blue-600 text-white font-semibold p-2 rounded-lg hover:bg-blue-700 flex-shrink-0"><i data-lucide="plus" class="w-5 h-5"></i></button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>

<!-- Modal Tambah/Edit Jenis Pembayaran -->
<div id="payment-type-modal" class="fixed inset-0 bg-black bg-opacity-50 z-40 hidden flex items-center justify-center p-4">
    <div class="bg-white p-8 rounded-xl shadow-xl w-full max-w-lg">
        <h2 id="modal-title" class="text-xl font-semibold text-gray-800 mb-6">Tambah Jenis Pembayaran</h2>
        <form id="modal-form" method="POST" action="dashboard.php?page=pembayaran-setting" class="space-y-4">
            <input type="hidden" name="form_type" value="payment_type">
            <input type="hidden" id="type-id" name="type_id">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label for="modal-payment-name" class="block text-sm font-medium text-gray-700 mb-1">Nama Pembayaran</label>
                    <input type="text" id="modal-payment-name" name="name" class="w-full px-3 py-2 border border-gray-300 rounded-lg" required>
                </div>
                <div>
                     <label for="modal-payment-type" class="block text-sm font-medium text-gray-700 mb-1">Tipe</label>
                    <select id="modal-payment-type" name="type" class="w-full py-2 px-3 border border-gray-300 rounded-lg">
                        <option value="Bulanan">Bulanan</option>
                        <option value="Periodik">Periodik</option>
                        <option value="Sekali Bayar">Sekali Bayar</option>
                    </select>
                </div>
            </div>
             <div>
                <label for="modal-default-amount" class="block text-sm font-medium text-gray-700 mb-1">Jumlah Default</label>
                <input type="number" id="modal-default-amount" name="default_amount" class="w-full px-3 py-2 border border-gray-300 rounded-lg" placeholder="500000" required>
            </div>
            <div>
                 <label for="modal-academic-year" class="block text-sm font-medium text-gray-700 mb-1">Tahun Ajaran</label>
                <select id="modal-academic-year" name="academic_year_id" class="w-full py-2 px-3 border border-gray-300 rounded-lg">
                    <?php foreach($academicYears as $year): ?>
                        <option value="<?php echo $year['id']; ?>"><?php echo htmlspecialchars($year['year_name']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Berlaku untuk Kelas</label>
                <div id="modal-class-assignment" class="grid grid-cols-2 sm:grid-cols-3 gap-2">
                    <div class="flex items-center"><input type="checkbox" id="class-all" name="applicable_classes[]" value="Semua Kelas" class="h-4 w-4"><label for="class-all" class="ml-2 text-sm">Semua Kelas</label></div>
                    <?php foreach ($all_class_names as $class_name): ?>
                    <div class="flex items-center">
                        <input type="checkbox" id="class-<?php echo strtolower(str_replace(' ', '-', $class_name)); ?>" name="applicable_classes[]" value="<?php echo htmlspecialchars($class_name); ?>" class="h-4 w-4">
                        <label for="class-<?php echo strtolower(str_replace(' ', '-', $class_name)); ?>" class="ml-2 text-sm"><?php echo htmlspecialchars($class_name); ?></label>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <div>
                 <label class="block text-sm font-medium text-gray-700 mb-1">Opsi Cicilan</label>
                <div class="flex items-center p-3 border rounded-lg">
                    <label for="modal-installment-toggle" class="inline-flex relative items-center cursor-pointer">
                        <input type="checkbox" id="modal-installment-toggle" name="can_installment" value="1" class="sr-only peer">
                        <div class="w-11 h-6 bg-gray-200 rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-blue-600"></div>
                        <span class="ml-3 text-sm font-medium text-gray-900">Bisa dicicil</span>
                    </label>
                </div>
            </div>
            <div class="flex justify-end pt-4 space-x-3">
                <button type="button" id="modal-cancel-btn" class="bg-gray-200 text-gray-800 font-semibold py-2 px-4 rounded-lg hover:bg-gray-300">Batal</button>
                <button type="submit" class="bg-blue-600 text-white font-semibold py-2 px-4 rounded-lg hover:bg-blue-700">Simpan</button>
            </div>
        </form>
    </div>
</div>

<script>
    const paymentTypesData = <?php echo json_encode($paymentTypes); ?>;
    let paymentTypes = [...paymentTypesData];
    const academicYearsData = <?php echo json_encode($academicYears); ?>;
    let academicYears = [...academicYearsData];

    const tabs = document.querySelectorAll('.tab-btn');
    const tabContents = document.querySelectorAll('.tab-content');
    const addPaymentTypeBtn = document.getElementById('add-payment-type-btn');
    const paymentTypeModal = document.getElementById('payment-type-modal');
    const modalCancelBtn = document.getElementById('modal-cancel-btn');
    const paymentTypesTableBody = document.getElementById('payment-types-table-body');
    const academicYearList = document.getElementById('academic-year-list');
    const newAcademicYearInput = document.getElementById('new-academic-year-input');
    const addAcademicYearBtn = document.getElementById('add-academic-year-btn');
    const modalForm = document.getElementById('modal-form');
    const modalTitle = document.getElementById('modal-title');

    tabs.forEach(tab => {
        tab.addEventListener('click', () => {
            tabs.forEach(t => {
                t.classList.remove('tab-active', 'border-blue-500', 'text-blue-600');
                t.classList.add('border-transparent', 'text-gray-500', 'hover:text-gray-700', 'hover:border-gray-300');
            });
            tab.classList.add('tab-active', 'border-blue-500', 'text-blue-600');
            tab.classList.remove('border-transparent', 'text-gray-500', 'hover:text-gray-700', 'hover:border-gray-300');

            tabContents.forEach(content => content.classList.add('hidden'));
            document.getElementById(`tab-content-${tab.dataset.tab}`).classList.remove('hidden');
        });
    });

    const renderPaymentTypes = () => {
        paymentTypesTableBody.innerHTML = '';
        paymentTypes.forEach(pt => {
            const row = document.createElement('tr');
            row.className = 'border-b';
            row.dataset.id = pt.id;
            row.innerHTML = `
                <td class="p-4 font-medium">${pt.name}</td>
                <td class="p-4">Rp ${new Intl.NumberFormat('id-ID').format(pt.default_amount)}</td>
                <td class="p-4">${pt.applicableClasses.join(', ')}</td>
                <td class="p-4 text-center">${pt.can_installment == 1 ? '<i data-lucide="check-circle" class="w-5 h-5 text-green-500 mx-auto"></i>' : '<i data-lucide="x-circle" class="w-5 h-5 text-red-500 mx-auto"></i>'}</td>
                <td class="p-4 flex space-x-2 justify-center">
                    <button class="edit-btn text-gray-500 hover:text-blue-600 p-1"><i data-lucide="edit" class="w-4 h-4"></i></button>
                    <button class="delete-btn text-gray-500 hover:text-red-600 p-1"><i data-lucide="trash-2" class="w-4 h-4"></i></button>
                </td>
            `;
            paymentTypesTableBody.appendChild(row);
        });
        lucide.createIcons();
    };

    const renderAcademicYears = () => {
        academicYearList.innerHTML = '';
        academicYearsData.forEach(year => {
            const li = document.createElement('li');
            li.className = `flex justify-between items-center p-3 rounded-lg ${year.is_active == 1 ? 'bg-green-100' : 'bg-gray-50'}`;
            li.innerHTML = `
                <div>
                    <span class="text-sm font-medium">${year.year_name}</span>
                    ${year.is_active == 1 ? '<span class="ml-2 text-xs font-semibold text-green-800 bg-green-200 px-2 py-1 rounded-full">Aktif</span>' : ''}
                </div>
                <div class="flex items-center space-x-2">
                    ${year.is_active == 0 ? `<a href="dashboard.php?page=pembayaran-setting&action=set_active_year&id=${year.id}" class="text-gray-500 hover:text-green-600 p-1" title="Jadikan Aktif"><i data-lucide="check-circle" class="w-4 h-4"></i></a>` : ''}
                    <a href="dashboard.php?page=pembayaran-setting&action=delete_academic_year&id=${year.id}" onclick="return confirm('Yakin ingin menghapus tahun ajaran ini?')" class="text-gray-500 hover:text-red-600 p-1" title="Hapus"><i data-lucide="trash-2" class="w-4 h-4"></i></a>
                </div>
            `;
            academicYearList.appendChild(li);
        });
        lucide.createIcons();
    };

    addPaymentTypeBtn.addEventListener('click', () => {
        modalForm.reset();
        document.getElementById('type-id').value = '';
        modalTitle.textContent = 'Tambah Jenis Pembayaran';
        paymentTypeModal.classList.remove('hidden');
    });

    modalCancelBtn.addEventListener('click', () => {
        paymentTypeModal.classList.add('hidden');
    });
    
    paymentTypesTableBody.addEventListener('click', (e) => {
        const button = e.target.closest('button');
        if (!button) return;

        const row = button.closest('tr');
        const typeId = row.dataset.id;
        const paymentType = paymentTypes.find(pt => pt.id == typeId);

        if (button.classList.contains('edit-btn')) {
            modalTitle.textContent = 'Edit Jenis Pembayaran';
            document.getElementById('type-id').value = paymentType.id;
            document.getElementById('modal-payment-name').value = paymentType.name;
            document.getElementById('modal-payment-type').value = paymentType.type;
            document.getElementById('modal-default-amount').value = paymentType.default_amount;
            document.getElementById('modal-installment-toggle').checked = paymentType.can_installment == 1;
            document.getElementById('modal-academic-year').value = paymentType.academic_year_id;
            
            document.querySelectorAll('#modal-class-assignment input').forEach(cb => cb.checked = false);
            paymentType.applicableClasses.forEach(cls => {
                const checkbox = document.querySelector(`#modal-class-assignment input[value="${cls}"]`);
                if(checkbox) checkbox.checked = true;
            });
            
            paymentTypeModal.classList.remove('hidden');
        } else if (button.classList.contains('delete-btn')) {
            if (confirm(`Apakah Anda yakin ingin menghapus "${paymentType.name}"?`)) {
                window.location.href = `dashboard.php?page=pembayaran-setting&action=delete_payment_type&id=${typeId}`;
            }
        }
    });

    renderPaymentTypes();
    renderAcademicYears();

    // Activate tab from URL
    const activeTab = new URLSearchParams(window.location.search).get('tab') || 'payment-types';
    const tabButton = document.querySelector(`.tab-btn[data-tab="${activeTab}"]`);
    if(tabButton) tabButton.click();
</script>
