<?php
// Pastikan config.php sudah dipanggil dan user memiliki hak akses
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
if (!isset($_SESSION['admin_id']) || !in_array($_SESSION['admin_role'], ['Super Admin', 'Admin Keuangan'])) {
    include '403.php'; // Halaman akses ditolak
    exit();
}

// Cek apakah ada data pembayaran sukses di session
$last_payment = null;
if (isset($_SESSION['last_payment_success'])) {
    $last_payment = $_SESSION['last_payment_success'];
    unset($_SESSION['last_payment_success']); // Hapus setelah ditampilkan
}

// --- Mengambil Data Dinamis dari Database ---
$active_year_query = $conn->query("SELECT id, year_name FROM academic_years WHERE is_active = 1 LIMIT 1");
$active_year = $active_year_query->fetch_assoc();
$active_year_id = $active_year ? (int)$active_year['id'] : null;
$active_year_name = $active_year ? $active_year['year_name'] : 'Tidak ada yang aktif';

$students_result = $conn->query("SELECT s.nis, s.name, c.name as class_name FROM students s LEFT JOIN classes c ON s.class_id = c.id ORDER BY s.name ASC");
$students = [];
if ($students_result) {
    while($row = $students_result->fetch_assoc()) {
        $students[] = $row;
    }
}

$paymentTypes = [];
if ($active_year_id) {
    $stmt = $conn->prepare("SELECT * FROM payment_types WHERE academic_year_id = ? ORDER BY name ASC");
    $stmt->bind_param("i", $active_year_id);
    $stmt->execute();
    $payment_types_result = $stmt->get_result();
    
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
}

// Ambil semua data pembayaran untuk kalkulasi sisa tagihan dan validasi
$all_payments_result = $conn->query("SELECT student_nis, payment_type_id, amount, note FROM payments");
$all_payments = [];
if ($all_payments_result) {
    while($row = $all_payments_result->fetch_assoc()) {
        $all_payments[] = $row;
    }
}
?>

<main class="flex-1 p-6 md:p-8 overflow-y-auto">
    <div class="max-w-4xl mx-auto">
        <div class="bg-white p-8 rounded-xl shadow-md">
            <div class="flex justify-between items-center mb-2">
                 <h2 class="text-xl font-semibold text-gray-800">Formulir Pembayaran Baru</h2>
                 <div class="text-sm font-semibold text-white bg-green-600 px-3 py-1 rounded-full">
                    Tahun Ajaran Aktif: <?php echo htmlspecialchars($active_year_name); ?>
                 </div>
            </div>
            <hr class="my-4">
            
            <?php if (isset($_GET['error'])): ?>
                <div class="bg-red-100 border-l-4 border-red-500 text-red-700 p-4 mb-6" role="alert">
                    <p class="font-bold">Gagal!</p>
                    <?php 
                        if ($_GET['error'] === 'duplicate') {
                            echo '<p>Pembayaran untuk periode ini sudah pernah dilakukan sebelumnya.</p>';
                        } elseif ($_GET['error'] === 'must_be_full') {
                            echo '<p>Pembayaran untuk jenis ini harus lunas dan tidak bisa dicicil.</p>';
                        } else {
                            echo '<p>Terjadi kesalahan yang tidak diketahui.</p>';
                        }
                    ?>
                </div>
            <?php endif; ?>

            <div id="student-selection-area">
                <div id="search-container">
                    <label for="search-student" class="block text-sm font-medium text-gray-700 mb-1">Cari Siswa</label>
                    <div class="relative">
                        <input type="text" id="search-student" name="search-student" class="w-full pl-10 pr-4 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500" placeholder="Ketik Nama atau NIS siswa...">
                        <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                            <i data-lucide="search" class="w-5 h-5 text-gray-400"></i>
                        </div>
                    </div>
                    <div id="search-results" class="relative"></div>
                </div>

                <div id="student-detail-card" class="hidden">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Siswa Terpilih</label>
                    <div class="bg-blue-50 border border-blue-200 p-4 rounded-lg flex items-center justify-between">
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-x-6 gap-y-2 text-sm">
                            <div>
                                <p class="text-gray-500">Nama</p>
                                <p id="student-name" class="font-medium text-gray-800"></p>
                            </div>
                            <div>
                                <p class="text-gray-500">NIS</p>
                                <p id="student-nis" class="font-medium text-gray-800"></p>
                            </div>
                            <div>
                                <p class="text-gray-500">Kelas</p>
                                <p id="student-class" class="font-medium text-gray-800"></p>
                            </div>
                        </div>
                        <button type="button" id="change-student-btn" class="text-sm text-blue-600 hover:underline font-semibold ml-4 flex-shrink-0">Ganti</button>
                    </div>
                </div>
            </div>

            <div id="payment-form-container" class="mt-6 border-t pt-6">
                <form id="payment-form" action="dashboard.php?page=pembayaran-input" method="POST" class="space-y-6">
                    <input type="hidden" name="form_type" value="payment">
                    <input type="hidden" id="student-nis-input" name="student_nis">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <label for="payment-type" class="block text-sm font-medium text-gray-700 mb-1">Jenis Pembayaran</label>
                            <select id="payment-type" name="payment_type" class="w-full py-2 px-3 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500" disabled>
                                <option value="">-- Pilih Siswa Terlebih Dahulu --</option>
                            </select>
                        </div>
                        <div id="period-container">
                            <!-- Konten dinamis untuk periode -->
                        </div>
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <label for="amount" class="block text-sm font-medium text-gray-700 mb-1">Jumlah Pembayaran</label>
                            <div class="relative">
                                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                    <span class="text-gray-500 sm:text-sm">Rp</span>
                                </div>
                                <input type="number" id="amount" name="amount" class="w-full pl-8 pr-4 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500" placeholder="500000" required>
                            </div>
                            <div id="balance-info" class="mt-2 text-sm"></div>
                        </div>
                        <div>
                            <label for="payment-method" class="block text-sm font-medium text-gray-700 mb-1">Metode Pembayaran</label>
                            <select id="payment-method" name="payment_method" class="w-full py-2 px-3 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500">
                                <option>Tunai</option>
                                <option>Transfer Bank</option>
                                <option>Dompet Digital</option>
                            </select>
                        </div>
                    </div>
                    <div>
                        <label for="payment-date" class="block text-sm font-medium text-gray-700 mb-1">Tanggal Bayar</label>
                        <input type="date" id="payment-date" name="payment_date" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500" required>
                    </div>
                    <div>
                        <label for="note" class="block text-sm font-medium text-gray-700 mb-1">Keterangan (Opsional)</label>
                        <textarea id="note" name="note" rows="3" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500" placeholder="Contoh: Pembayaran untuk bulan Juli"></textarea>
                    </div>
                    <div class="flex justify-end pt-4">
                        <button type="submit" class="bg-blue-600 text-white font-semibold py-2 px-6 rounded-lg hover:bg-blue-700">
                            Simpan Pembayaran
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</main>

<!-- Modal Sukses Pembayaran -->
<div id="success-modal" class="fixed inset-0 bg-black bg-opacity-50 z-50 <?php echo $last_payment ? 'flex' : 'hidden'; ?> items-center justify-center p-4">
    <div class="bg-white p-8 rounded-xl shadow-xl w-full max-w-lg">
        <div id="receipt-content">
            <div class="text-center mb-6">
                <i data-lucide="check-circle-2" class="w-16 h-16 text-green-500 mx-auto"></i>
                <h2 class="text-2xl font-bold text-gray-800 mt-4">Pembayaran Berhasil!</h2>
            </div>
            <div class="border-t border-b py-4 space-y-2 text-sm">
                <div class="flex justify-between"><span class="text-gray-500">Nama Siswa:</span> <span class="font-semibold" id="receipt-student-name"></span></div>
                <div class="flex justify-between"><span class="text-gray-500">NIS:</span> <span class="font-semibold" id="receipt-student-nis"></span></div>
                <div class="flex justify-between"><span class="text-gray-500">Kelas:</span> <span class="font-semibold" id="receipt-student-class"></span></div>
                <hr class="my-2">
                <div class="flex justify-between"><span class="text-gray-500">Jenis Pembayaran:</span> <span class="font-semibold" id="receipt-payment-type"></span></div>
                <div class="flex justify-between"><span class="text-gray-500">Tanggal Bayar:</span> <span class="font-semibold" id="receipt-payment-date"></span></div>
                <div class="flex justify-between"><span class="text-gray-500">Keterangan:</span> <span class="font-semibold" id="receipt-note"></span></div>
                <div class="flex justify-between text-lg"><span class="text-gray-600 font-bold">TOTAL BAYAR:</span> <span class="font-extrabold text-green-600" id="receipt-amount"></span></div>
                <div id="receipt-status-container" class="hidden">
                    <hr class="my-2">
                    <div class="flex justify-between"><span class="text-gray-500">Status:</span> <span class="font-semibold" id="receipt-payment-status"></span></div>
                    <div class="flex justify-between"><span class="text-gray-500">Sisa Tagihan:</span> <span class="font-semibold text-red-600" id="receipt-remaining"></span></div>
                </div>
            </div>
        </div>
        <div class="flex justify-end pt-6 space-x-3">
            <button id="print-receipt-btn" class="bg-gray-200 text-gray-800 font-semibold py-2 px-4 rounded-lg hover:bg-gray-300 flex items-center space-x-2">
                <i data-lucide="printer" class="w-4 h-4"></i><span>Cetak</span>
            </button>
            <button id="close-success-modal-btn" class="bg-blue-600 text-white font-semibold py-2 px-4 rounded-lg hover:bg-blue-700">Tutup</button>
        </div>
    </div>
</div>

<script>
    const studentsData = <?php echo json_encode($students); ?>;
    const paymentTypesData = <?php echo json_encode($paymentTypes); ?>;
    const allPaymentsData = <?php echo json_encode($all_payments); ?>;
    const lastPaymentData = <?php echo json_encode($last_payment); ?>;

    const searchInput = document.getElementById('search-student');
    const searchResultsContainer = document.getElementById('search-results');
    const studentDetailCard = document.getElementById('student-detail-card');
    const searchContainer = document.getElementById('search-container');
    const changeStudentBtn = document.getElementById('change-student-btn');
    const paymentTypeSelect = document.getElementById('payment-type');
    const studentNisInput = document.getElementById('student-nis-input');
    const periodContainer = document.getElementById('period-container');
    const successModal = document.getElementById('success-modal');
    const closeSuccessModalBtn = document.getElementById('close-success-modal-btn');
    const printReceiptBtn = document.getElementById('print-receipt-btn');
    const amountInput = document.getElementById('amount');
    const balanceInfo = document.getElementById('balance-info');

    searchInput.addEventListener('input', () => {
        const query = searchInput.value.toLowerCase();
        searchResultsContainer.innerHTML = '';
        if (query.length < 2) return;

        const filteredStudents = studentsData.filter(student => 
            student.name.toLowerCase().includes(query) || student.nis.includes(query)
        );

        if (filteredStudents.length > 0) {
            const list = document.createElement('div');
            list.className = 'absolute w-full mt-1 bg-white border border-gray-300 rounded-lg shadow-lg z-10';
            filteredStudents.forEach(student => {
                const item = document.createElement('a');
                item.href = '#';
                item.className = 'block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100';
                item.innerHTML = `<span class="font-semibold">${student.name}</span> - ${student.nis}`;
                item.addEventListener('click', (e) => {
                    e.preventDefault();
                    selectStudent(student);
                });
                list.appendChild(item);
            });
            searchResultsContainer.appendChild(list);
        }
    });

    const selectStudent = (student) => {
        document.getElementById('student-name').textContent = student.name;
        document.getElementById('student-nis').textContent = student.nis;
        document.getElementById('student-class').textContent = student.class_name;
        studentNisInput.value = student.nis;
        searchContainer.classList.add('hidden');
        studentDetailCard.classList.remove('hidden');
        searchInput.value = '';
        searchResultsContainer.innerHTML = '';
        
        populatePaymentTypes(student.class_name);
        paymentTypeSelect.disabled = false;
    };

    changeStudentBtn.addEventListener('click', () => {
        studentDetailCard.classList.add('hidden');
        searchContainer.classList.remove('hidden');
        paymentTypeSelect.innerHTML = '<option value="">-- Pilih Siswa Terlebih Dahulu --</option>';
        paymentTypeSelect.disabled = true;
        studentNisInput.value = '';
        searchInput.focus();
    });

    const populatePaymentTypes = (studentClass) => {
        const filteredTypes = paymentTypesData.filter(pt => 
            pt.applicableClasses.includes('Semua Kelas') || pt.applicableClasses.includes(studentClass)
        );

        paymentTypeSelect.innerHTML = '<option value="">-- Pilih Jenis --</option>';
        filteredTypes.forEach(pt => {
            const option = document.createElement('option');
            option.value = pt.id;
            option.textContent = pt.name;
            option.dataset.type = pt.type;
            option.dataset.amount = pt.default_amount;
            option.dataset.installment = pt.can_installment;
            paymentTypeSelect.appendChild(option);
        });
    };

    paymentTypeSelect.addEventListener('change', (e) => {
        periodContainer.innerHTML = '';
        balanceInfo.innerHTML = '';
        amountInput.readOnly = false;
        amountInput.classList.remove('bg-gray-100');

        const selectedOption = e.target.options[e.target.selectedIndex];
        if (!selectedOption.value) return;

        const type = selectedOption.dataset.type;
        const defaultAmount = parseFloat(selectedOption.dataset.amount);
        const canInstallment = selectedOption.dataset.installment == 1;
        
        amountInput.value = defaultAmount;

        if (!canInstallment) {
            amountInput.readOnly = true;
            amountInput.classList.add('bg-gray-100');
            balanceInfo.innerHTML = `<p class="text-blue-600 font-semibold">Pembayaran ini harus lunas.</p>`;
        } else {
            displayBalanceInfo();
        }

        if (type === 'Bulanan') {
            const studentNis = studentNisInput.value;
            const paymentTypeId = e.target.value;
            const paidMonths = allPaymentsData
                .filter(p => p.student_nis == studentNis && p.payment_type_id == paymentTypeId)
                .map(p => p.note.match(/Pembayaran bulan (\w+)/)?.[1])
                .filter(Boolean);

            const months = ['Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni'];
            let monthOptions = months.map(month => `<option ${paidMonths.includes(month) ? 'disabled' : ''}>${month}</option>`).join('');
            
            periodContainer.innerHTML = `
                <label for="bulan" class="block text-sm font-medium text-gray-700 mb-1">Pilih Bulan</label>
                <select id="bulan" name="bulan" class="w-full py-2 px-3 border border-gray-300 rounded-lg">${monthOptions}</select>
            `;
        } else if (type === 'Periodik') {
            const studentNis = studentNisInput.value;
            const paymentTypeId = e.target.value;
            const paidSemesters = allPaymentsData
                .filter(p => p.student_nis == studentNis && p.payment_type_id == paymentTypeId)
                .map(p => p.note.match(/Pembayaran untuk (Semester \w+)/)?.[1])
                .filter(Boolean);

            const semesters = ['Semester Ganjil', 'Semester Genap'];
            let semesterOptions = semesters.map(sem => `<option ${paidSemesters.includes(sem) ? 'disabled' : ''}>${sem}</option>`).join('');
            
            periodContainer.innerHTML = `
                <label for="periode" class="block text-sm font-medium text-gray-700 mb-1">Periode</label>
                <select id="periode" name="periode" class="w-full py-2 px-3 border border-gray-300 rounded-lg">${semesterOptions}</select>
            `;
        }
    });

    const displayBalanceInfo = () => {
        const studentNis = studentNisInput.value;
        const paymentTypeId = paymentTypeSelect.value;
        if (!studentNis || !paymentTypeId) return;

        const paymentType = paymentTypesData.find(pt => pt.id == paymentTypeId);
        if (!paymentType || paymentType.can_installment != 1) {
            balanceInfo.innerHTML = '';
            return;
        }

        const relevantPayments = allPaymentsData.filter(p => p.student_nis == studentNis && p.payment_type_id == paymentTypeId);
        const totalPaid = relevantPayments.reduce((sum, p) => sum + parseFloat(p.amount), 0);
        const remaining = paymentType.default_amount - totalPaid;

        if (remaining <= 0) {
            balanceInfo.innerHTML = `<p class="text-green-600 font-semibold">Status: LUNAS</p>`;
        } else {
            balanceInfo.innerHTML = `<p class="text-red-600 font-semibold">Sisa Tagihan: Rp ${new Intl.NumberFormat('id-ID').format(remaining)}</p>`;
        }
    };

    document.getElementById('payment-date').valueAsDate = new Date();

    // Logika Modal Sukses
    if (lastPaymentData) {
        document.getElementById('receipt-student-name').textContent = lastPaymentData.student_name;
        document.getElementById('receipt-student-nis').textContent = lastPaymentData.student_nis;
        document.getElementById('receipt-student-class').textContent = lastPaymentData.class_name;
        document.getElementById('receipt-payment-type').textContent = lastPaymentData.payment_type;
        document.getElementById('receipt-payment-date').textContent = new Date(lastPaymentData.payment_date).toLocaleDateString('id-ID', {day:'numeric', month:'long', year:'numeric'});
        document.getElementById('receipt-note').textContent = lastPaymentData.note;
        document.getElementById('receipt-amount').textContent = 'Rp ' + new Intl.NumberFormat('id-ID').format(lastPaymentData.amount);
        
        if (lastPaymentData.payment_status) {
            document.getElementById('receipt-status-container').classList.remove('hidden');
            document.getElementById('receipt-payment-status').textContent = lastPaymentData.payment_status;
            document.getElementById('receipt-remaining').textContent = 'Rp ' + new Intl.NumberFormat('id-ID').format(lastPaymentData.remaining_balance);
        }
    }

    if(closeSuccessModalBtn) {
        closeSuccessModalBtn.addEventListener('click', () => {
            successModal.classList.add('hidden');
        });
    }

    if(printReceiptBtn) {
        printReceiptBtn.addEventListener('click', () => {
            const printContent = document.getElementById('receipt-content').innerHTML;
            const originalContent = document.body.innerHTML;
            document.body.innerHTML = `<div class="p-8">${printContent}</div>`;
            window.print();
            document.body.innerHTML = originalContent;
            window.location.reload();
        });
    }
</script>
