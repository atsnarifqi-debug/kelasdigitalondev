<?php
// Pastikan config.php sudah dipanggil dan user memiliki hak akses
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
if (!isset($_SESSION['admin_id']) || !in_array($_SESSION['admin_role'], ['Super Admin', 'Admin Keuangan'])) {
    include '403.php'; // Halaman akses ditolak
    exit();
}

// --- Mengambil Data Dinamis dari Database ---

// 1. Ambil semua data siswa untuk fitur pencarian
$students_result = $conn->query("SELECT s.id, s.nis, s.name, c.name as class_name, s.dob, s.father_name, s.mother_name, s.entry_year FROM students s LEFT JOIN classes c ON s.class_id = c.id ORDER BY s.name ASC");
$students_for_search = [];
if ($students_result) {
    while ($row = $students_result->fetch_assoc()) {
        $students_for_search[] = $row;
    }
}

// 2. Ambil semua kelas untuk filter
$classes_result = $conn->query("SELECT id, name FROM classes ORDER BY name ASC");
$classes = [];
if ($classes_result) {
    while ($row = $classes_result->fetch_assoc()) {
        $classes[] = $row;
    }
}

// 3. Ambil semua tahun ajaran untuk filter
$academic_years_result = $conn->query("SELECT * FROM academic_years ORDER BY year_name DESC");
$academicYears = [];
if ($academic_years_result) {
    while ($row = $academic_years_result->fetch_assoc()) {
        $academicYears[] = $row;
    }
}

// 4. Logika Filter dan Pengambilan Data Laporan
$report_type = $_GET['report_type'] ?? 'laporan_kelas';
$student_nis = $_GET['nis'] ?? '';
$selected_class_id = $_GET['class_id'] ?? ($classes[0]['id'] ?? null);
$academic_year_id = $_GET['academic_year_id'] ?? ($conn->query("SELECT id FROM academic_years WHERE is_active = 1 LIMIT 1")->fetch_assoc()['id'] ?? null);

$year_name_for_date_query = $conn->query("SELECT year_name FROM academic_years WHERE id = $academic_year_id");
$year_name_for_date = $year_name_for_date_query ? $year_name_for_date_query->fetch_assoc()['year_name'] : date('Y').'/'.(date('Y')+1);
$start_year_default = (int)explode('/', $year_name_for_date)[0];
$start_date = $_GET['start_date'] ?? "";
$end_date = $_GET['end_date'] ?? "";


$pemasukan_data = [];
$tunggakan_data = [];
$report_title = 'Laporan';
$total_pemasukan = 0;
$total_tunggakan = 0;
$selected_student = null;
$student_payments = [];
$student_arrears = [];

if ($report_type === 'laporan_kelas' && $selected_class_id) {
    $selected_class_name = '';
    foreach($classes as $class) {
        if ($class['id'] == $selected_class_id) {
            $selected_class_name = $class['name'];
            break;
        }
    }
    $report_title = 'Laporan Kelas: ' . htmlspecialchars($selected_class_name);
    
    // Ambil data pemasukan untuk kelas yang dipilih
    $sql_pemasukan = "SELECT p.payment_date, s.name as student_name, pt.name as payment_type, p.amount, p.note 
                      FROM payments p 
                      JOIN students s ON p.student_nis = s.nis 
                      JOIN payment_types pt ON p.payment_type_id = pt.id 
                      WHERE s.class_id = ? AND pt.academic_year_id = ?";
    if(!empty($start_date) && !empty($end_date)){
        $sql_pemasukan .= " AND p.payment_date BETWEEN ? AND ?";
    }
    $stmt_pemasukan = $conn->prepare($sql_pemasukan);
    if(!empty($start_date) && !empty($end_date)){
        $stmt_pemasukan->bind_param("iiss", $selected_class_id, $academic_year_id, $start_date, $end_date);
    } else {
        $stmt_pemasukan->bind_param("ii", $selected_class_id, $academic_year_id);
    }
    $stmt_pemasukan->execute();
    $result = $stmt_pemasukan->get_result();
    if($result) {
        while($row = $result->fetch_assoc()) {
            $pemasukan_data[] = $row;
            $total_pemasukan += $row['amount'];
        }
    }
    $stmt_pemasukan->close();
    
    // Logika untuk mencari tunggakan per kelas
    $students_in_class_q = $conn->prepare("SELECT s.nis, s.name, c.name FROM students s JOIN classes c ON s.class_id = c.id WHERE s.class_id = ?");
    $students_in_class_q->bind_param("i", $selected_class_id);
    $students_in_class_q->execute();
    $students_in_class_result = $students_in_class_q->get_result();

    while($student = $students_in_class_result->fetch_assoc()){
         $payment_types_query = $conn->prepare("SELECT pt.*, ay.year_name FROM payment_types pt JOIN academic_years ay ON pt.academic_year_id = ay.id WHERE pt.academic_year_id = ?");
        $payment_types_query->bind_param("i", $academic_year_id);
        $payment_types_query->execute();
        $payment_types_result = $payment_types_query->get_result();

        while($pt = $payment_types_result->fetch_assoc()){
            if ($pt['type'] === 'Bulanan') {
                $current_date = new DateTime();
                $start_year = (int)explode('/', $pt['year_name'])[0];
                $months = [7=>"Juli", 8=>"Agustus", 9=>"September", 10=>"Oktober", 11=>"November", 12=>"Desember", 1=>"Januari", 2=>"Februari", 3=>"Maret", 4=>"April", 5=>"Mei", 6=>"Juni"];
                
                foreach($months as $m => $month_name) {
                    $year_to_check = ($m >= 7) ? $start_year : $start_year + 1;
                    $month_date = new DateTime("$year_to_check-$m-01");

                    if ($month_date > $current_date) continue;

                    $note_to_check = "Pembayaran bulan " . $month_name;
                    $check_spp = $conn->prepare("SELECT id FROM payments WHERE student_nis = ? AND payment_type_id = ? AND note LIKE ?");
                    $search_note = $note_to_check . '%';
                    $check_spp->bind_param("sis", $student['nis'], $pt['id'], $search_note);
                    $check_spp->execute();
                    if($check_spp->get_result()->num_rows == 0){
                        $tunggakan_data[] = ['student_name' => $student['name'], 'type' => $pt['name'], 'arrears' => "Bulan {$month_name} ({$pt['year_name']})", 'amount' => $pt['default_amount']];
                        $total_tunggakan += $pt['default_amount'];
                    }
                    $check_spp->close();
                }
            }
        }
    }

} elseif ($report_type === 'riwayat_siswa' && !empty($student_nis)) {
    $stmt = $conn->prepare("SELECT s.id, s.nis, s.name, c.name as class_name, s.dob, s.father_name, s.mother_name, s.entry_year FROM students s LEFT JOIN classes c ON s.class_id = c.id WHERE s.nis = ?");
    $stmt->bind_param("s", $student_nis);
    $stmt->execute();
    $selected_student = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($selected_student) {
        $report_title = 'Riwayat Siswa: ' . htmlspecialchars($selected_student['name']);
        
        // Ambil semua riwayat pembayaran siswa
        $stmt_payments = $conn->prepare("SELECT p.payment_date, pt.name as payment_type, p.amount, p.note, ay.year_name FROM payments p JOIN payment_types pt ON p.payment_type_id = pt.id LEFT JOIN academic_years ay ON pt.academic_year_id = ay.id WHERE p.student_nis = ? ORDER BY p.payment_date DESC");
        $stmt_payments->bind_param("s", $student_nis);
        $stmt_payments->execute();
        $payments_result = $stmt_payments->get_result();
        while($row = $payments_result->fetch_assoc()) {
            $student_payments[] = $row;
        }
        $stmt_payments->close();
        
        // [PERBAIKAN] Logika untuk mencari semua tanggungan siswa
        $all_payment_types_query = $conn->query("SELECT pt.*, ay.year_name FROM payment_types pt JOIN academic_years ay ON pt.academic_year_id = ay.id ORDER BY ay.year_name DESC, pt.name ASC");
        while($pt = $all_payment_types_query->fetch_assoc()){
            // Cek apakah pembayaran ini berlaku untuk kelas siswa
            $is_applicable = false;
            $applicability_result = $conn->query("SELECT class_level FROM payment_class_applicability WHERE payment_type_id = " . $pt['id']);
            while($class_row = $applicability_result->fetch_assoc()){
                if($class_row['class_level'] === 'Semua Kelas' || strpos($selected_student['class_name'], explode(' ', $class_row['class_level'])[1]) !== false){
                    $is_applicable = true;
                    break;
                }
            }

            if($is_applicable){
                if ($pt['type'] === 'Bulanan') {
                    $current_date = new DateTime(); // Menggunakan tanggal hari ini
                    $start_year = (int)explode('/', $pt['year_name'])[0];
                    $months = [7=>"Juli", 8=>"Agustus", 9=>"September", 10=>"Oktober", 11=>"November", 12=>"Desember", 1=>"Januari", 2=>"Februari", 3=>"Maret", 4=>"April", 5=>"Mei", 6=>"Juni"];
                    
                    foreach($months as $m => $month_name) {
                        $year_to_check = ($m >= 7) ? $start_year : $start_year + 1;
                        $month_date = new DateTime("$year_to_check-$m-01");

                        if ($month_date > $current_date) continue; // Lewati bulan yang akan datang

                        $note_to_check = "Pembayaran bulan " . $month_name;
                        $found = false;
                        foreach($student_payments as $p) { 
                            if($p['payment_type'] === $pt['name'] && $p['year_name'] === $pt['year_name'] && strpos($p['note'], $note_to_check) !== false) {
                                $found = true;
                                break;
                            }
                        }
                        if(!$found) {
                            $student_arrears[] = ['type' => $pt['name'], 'note' => "Bulan {$month_name} ({$pt['year_name']})", 'amount' => $pt['default_amount']];
                        }
                    }
                } else { // Periodik atau Sekali Bayar
                     $total_paid_stmt = $conn->prepare("SELECT SUM(amount) as total_paid FROM payments WHERE student_nis = ? AND payment_type_id = ?");
                     $total_paid_stmt->bind_param("si", $student_nis, $pt['id']);
                     $total_paid_stmt->execute();
                     $total_paid = $total_paid_stmt->get_result()->fetch_assoc()['total_paid'] ?? 0;
                     $total_paid_stmt->close();

                     $remaining = $pt['default_amount'] - $total_paid;
                     if($remaining > 0){
                         $student_arrears[] = ['type' => $pt['name'], 'note' => "Sisa Tagihan ({$pt['year_name']})", 'amount' => $remaining];
                     }
                }
            }
        }
    }
}
?>

<main class="flex-1 p-6 md:p-8">
    <div class="max-w-7xl mx-auto">
        <!-- Filter Section -->
        <div class="bg-white p-6 rounded-xl shadow-md mb-6">
            <h2 class="text-xl font-semibold text-gray-800 mb-4">Filter Laporan</h2>
            <form id="report-filter-form" method="GET">
                <input type="hidden" name="page" value="laporan">
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
                    <div>
                        <label for="report-type" class="block text-sm font-medium text-gray-700 mb-1">Jenis Laporan</label>
                        <select id="report-type" name="report_type" class="w-full py-2 px-3 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500">
                            <option value="laporan_kelas" <?php echo ($report_type === 'laporan_kelas') ? 'selected' : ''; ?>>Laporan per Kelas</option>
                            <option value="riwayat_siswa" <?php echo ($report_type === 'riwayat_siswa') ? 'selected' : ''; ?>>Riwayat per Siswa</option>
                        </select>
                    </div>
                </div>
                
                <!-- Filter untuk Laporan per Kelas -->
                <div id="filter-laporan-kelas" class="mt-4 grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4 <?php echo ($report_type !== 'laporan_kelas') ? 'hidden' : ''; ?>">
                    <div>
                        <label for="class-filter" class="block text-sm font-medium text-gray-700 mb-1">Pilih Kelas</label>
                        <select id="class-filter" name="class_id" class="w-full py-2 px-3 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500">
                            <?php foreach ($classes as $class): ?>
                                <option value="<?php echo $class['id']; ?>" <?php echo ($class['id'] == $selected_class_id) ? 'selected' : ''; ?>><?php echo htmlspecialchars($class['name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label for="academic-year-filter" class="block text-sm font-medium text-gray-700 mb-1">Tahun Ajaran</label>
                        <select id="academic-year-filter" name="academic_year_id" class="w-full py-2 px-3 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500">
                            <?php foreach ($academicYears as $year): ?>
                                <option value="<?php echo $year['id']; ?>" <?php echo ($year['id'] == $academic_year_id) ? 'selected' : ''; ?>><?php echo htmlspecialchars($year['year_name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label for="start-date" class="block text-sm font-medium text-gray-700 mb-1">Tanggal Mulai</label>
                        <input type="date" id="start-date" name="start_date" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500" value="<?php echo $start_date; ?>">
                    </div>
                    <div>
                        <label for="end-date" class="block text-sm font-medium text-gray-700 mb-1">Tanggal Selesai</label>
                        <input type="date" id="end-date" name="end_date" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500" value="<?php echo $end_date; ?>">
                    </div>
                </div>
                
                <!-- Filter untuk Riwayat per Siswa -->
                <div id="filter-riwayat-siswa" class="mt-4 <?php echo ($report_type !== 'riwayat_siswa') ? 'hidden' : ''; ?>">
                     <label for="student-search-input" class="block text-sm font-medium text-gray-700 mb-1">Cari Siswa</label>
                     <div class="relative">
                        <input type="text" id="student-search-input" class="w-full pl-10 pr-4 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500" placeholder="Ketik Nama atau NIS siswa..." value="<?php echo htmlspecialchars($selected_student['name'] ?? ''); ?>">
                        <input type="hidden" id="nis-hidden-input" name="nis" value="<?php echo htmlspecialchars($student_nis); ?>">
                        <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                            <i data-lucide="search" class="w-5 h-5 text-gray-400"></i>
                        </div>
                        <div id="search-results" class="absolute w-full mt-1 bg-white border border-gray-300 rounded-lg shadow-lg z-10"></div>
                    </div>
                </div>

                <div class="flex justify-end mt-4">
                    <button id="show-report-btn" type="submit" class="w-full md:w-auto bg-blue-600 text-white font-semibold py-2 px-6 rounded-lg hover:bg-blue-700 flex items-center justify-center space-x-2">
                        <i data-lucide="filter" class="w-5 h-5"></i>
                        <span>Tampilkan Laporan</span>
                    </button>
                </div>
            </form>
        </div>

        <!-- Report Display Section -->
        <div id="print-area" class="bg-white p-6 rounded-xl shadow-md">
            <!-- Konten laporan akan ditampilkan di sini oleh JavaScript -->
        </div>
    </div>
</main>

<script>
    const studentsData = <?php echo json_encode($students_for_search); ?>;
    const reportType = '<?php echo $report_type; ?>';
    const reportTitle = '<?php echo addslashes($report_title); ?>';
    const pemasukanData = <?php echo json_encode($pemasukan_data); ?>;
    const totalPemasukan = <?php echo $total_pemasukan; ?>;
    const tunggakanData = <?php echo json_encode($tunggakan_data); ?>;
    const totalTunggakan = <?php echo $total_tunggakan; ?>;
    const selectedStudent = <?php echo json_encode($selected_student); ?>;
    const studentPayments = <?php echo json_encode($student_payments); ?>;
    const studentArrears = <?php echo json_encode($student_arrears); ?>;

    const reportTypeSelect = document.getElementById('report-type');
    const filterLaporanKelas = document.getElementById('filter-laporan-kelas');
    const filterRiwayatSiswa = document.getElementById('filter-riwayat-siswa');
    const studentSearchInput = document.getElementById('student-search-input');
    const searchResultsContainer = document.getElementById('search-results');
    const nisHiddenInput = document.getElementById('nis-hidden-input');
    const reportFilterForm = document.getElementById('report-filter-form');
    const printArea = document.getElementById('print-area');

    reportTypeSelect.addEventListener('change', () => {
        if (reportTypeSelect.value === 'riwayat_siswa') {
            filterLaporanKelas.classList.add('hidden');
            filterRiwayatSiswa.classList.remove('hidden');
        } else {
            filterLaporanKelas.classList.remove('hidden');
            filterRiwayatSiswa.classList.add('hidden');
        }
    });

    studentSearchInput.addEventListener('input', () => {
        const query = studentSearchInput.value.toLowerCase();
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
                    studentSearchInput.value = student.name;
                    nisHiddenInput.value = student.nis;
                    searchResultsContainer.innerHTML = '';
                });
                list.appendChild(item);
            });
            searchResultsContainer.appendChild(list);
        }
    });
    
    // Render tabel
    let contentHtml = '';
    if (reportType === 'laporan_kelas') {
        contentHtml = `
            <div class="space-y-6">
                <div>
                    <h3 class="text-lg font-semibold text-gray-800 mb-4">Ringkasan Pemasukan</h3>
                    <div class="overflow-x-auto">
                        <table class="w-full text-left">
                            <thead><tr class="bg-gray-50 border-b"><th class="p-4 font-semibold text-gray-600">Tanggal</th><th class="p-4 font-semibold text-gray-600">Nama Siswa</th><th class="p-4 font-semibold text-gray-600">Jenis Pembayaran</th><th class="p-4 font-semibold text-gray-600 text-right">Jumlah</th></tr></thead>
                            <tbody>
                                ${pemasukanData.map(item => `
                                    <tr class="border-b">
                                        <td class="p-4">${new Date(item.payment_date).toLocaleDateString('id-ID', {day:'numeric', month:'long', year:'numeric'})}</td>
                                        <td class="p-4">${item.student_name}</td>
                                        <td class="p-4">${item.payment_type}</td>
                                        <td class="p-4 text-right">Rp ${new Intl.NumberFormat('id-ID').format(item.amount)}</td>
                                    </tr>
                                `).join('')}
                                <tr class="bg-gray-100 font-bold"><td class="p-4" colspan="3">Total</td><td class="p-4 text-right">Rp ${new Intl.NumberFormat('id-ID').format(totalPemasukan)}</td></tr>
                            </tbody>
                        </table>
                    </div>
                </div>
                <div>
                    <h3 class="text-lg font-semibold text-gray-800 mb-4">Rincian Tunggakan</h3>
                    <div class="overflow-x-auto">
                        <table class="w-full text-left">
                            <thead><tr class="bg-gray-50 border-b"><th class="p-4 font-semibold text-gray-600">Nama Siswa</th><th class="p-4 font-semibold text-gray-600">Jenis Tunggakan</th><th class="p-4 font-semibold text-gray-600">Keterangan</th><th class="p-4 font-semibold text-gray-600 text-right">Jumlah</th></tr></thead>
                            <tbody>
                                ${tunggakanData.map(item => `
                                    <tr class="border-b">
                                        <td class="p-4">${item.student_name}</td>
                                        <td class="p-4">${item.type}</td>
                                        <td class="p-4">${item.arrears}</td>
                                        <td class="p-4 text-right text-red-600">Rp ${new Intl.NumberFormat('id-ID').format(item.amount)}</td>
                                    </tr>
                                `).join('')}
                                <tr class="bg-gray-100 font-bold"><td class="p-4" colspan="3">Total</td><td class="p-4 text-right text-red-600">Rp ${new Intl.NumberFormat('id-ID').format(totalTunggakan)}</td></tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        `;
    } else if (reportType === 'riwayat_siswa' && selectedStudent) {
        contentHtml = `
            <div id="student-report-container" class="space-y-6">
                <div class="bg-white p-6 rounded-xl shadow-md border">
                     <h3 class="text-lg font-semibold text-gray-700 mb-2">Profil Siswa</h3>
                     <div class="grid grid-cols-2 sm:grid-cols-3 gap-4 text-sm">
                        <div><p class="text-gray-500">Nama</p><p class="font-medium text-gray-800">${selectedStudent.name}</p></div>
                        <div><p class="text-gray-500">NIS</p><p class="font-medium text-gray-800">${selectedStudent.nis}</p></div>
                        <div><p class="text-gray-500">Kelas</p><p class="font-medium text-gray-800">${selectedStudent.class_name}</p></div>
                        <div><p class="text-gray-500">Tanggal Lahir</p><p class="font-medium text-gray-800">${new Date(selectedStudent.dob).toLocaleDateString('id-ID', {day:'numeric', month:'long', year:'numeric'})}</p></div>
                        <div><p class="text-gray-500">Nama Ayah</p><p class="font-medium text-gray-800">${selectedStudent.father_name}</p></div>
                        <div><p class="text-gray-500">Nama Ibu</p><p class="font-medium text-gray-800">${selectedStudent.mother_name}</p></div>
                    </div>
                </div>
                <div class="bg-white p-6 rounded-xl shadow-md border">
                    <h3 class="text-lg font-semibold text-gray-700 mb-4">Riwayat Pembayaran</h3>
                    <div class="overflow-x-auto">
                        <table id="history-table" class="w-full text-left">
                            <thead><tr class="bg-gray-50 border-b"><th class="p-4 font-semibold text-gray-600">Tanggal</th><th class="p-4 font-semibold text-gray-600">Keterangan</th><th class="p-4 font-semibold text-gray-600 text-right">Jumlah</th></tr></thead>
                            <tbody>
                                ${studentPayments.map(p => `
                                    <tr class="border-b"><td class="p-4">${new Date(p.payment_date).toLocaleDateString('id-ID', {day:'numeric', month:'long', year:'numeric'})}</td><td class="p-4">${p.payment_type} (${p.note})</td><td class="p-4 text-right">Rp ${new Intl.NumberFormat('id-ID').format(p.amount)}</td></tr>
                                `).join('')}
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="bg-white p-6 rounded-xl shadow-md border">
                    <h3 class="text-lg font-semibold text-gray-700 mb-4">Tanggungan</h3>
                    <div class="overflow-x-auto">
                        <table id="arrears-table" class="w-full text-left">
                            <thead><tr class="bg-gray-50 border-b"><th class="p-4 font-semibold text-gray-600">Jenis Tagihan</th><th class="p-4 font-semibold text-gray-600 text-right">Jumlah</th></tr></thead>
                            <tbody>
                                ${studentArrears.map(a => `
                                    <tr class="border-b"><td class="p-4">${a.type} (${a.note})</td><td class="p-4 text-right text-red-600">Rp ${new Intl.NumberFormat('id-ID').format(a.amount)}</td></tr>
                                `).join('')}
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        `;
    } else {
        contentHtml = `<p class="text-center text-gray-500">Silakan pilih filter untuk menampilkan laporan.</p>`;
    }
    
    printArea.innerHTML = `
        <div id="report-header" class="flex justify-between items-start mb-4">
            <div>
                <h2 id="report-title" class="text-xl font-semibold text-gray-800">${reportTitle}</h2>
            </div>
            <div class="relative print:hidden">
                <button id="export-btn" class="bg-gray-200 text-gray-800 font-semibold py-2 px-4 rounded-lg hover:bg-gray-300 flex items-center space-x-2">
                    <i data-lucide="download" class="w-5 h-5"></i>
                    <span>Unduh / Cetak</span>
                    <i data-lucide="chevron-down" class="w-4 h-4"></i>
                </button>
                 <div id="export-options" class="hidden absolute right-0 mt-2 w-48 bg-white rounded-md shadow-lg z-10">
                    <a href="#" id="print-link" class="flex items-center px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">
                        <i data-lucide="printer" class="w-4 h-4 mr-2"></i> Cetak Halaman
                    </a>
                </div>
            </div>
        </div>
        ${contentHtml}
    `;
    lucide.createIcons();

    document.getElementById('export-btn').addEventListener('click', () => {
        document.getElementById('export-options').classList.toggle('hidden');
    });
    document.getElementById('print-link').addEventListener('click', (e) => {
        e.preventDefault();
        window.print();
    });
</script>
