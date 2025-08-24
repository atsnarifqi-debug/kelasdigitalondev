<?php
// Memanggil file konfigurasi utama
require_once 'config.php';

// --- Mengambil Data Dinamis Awal ---
// (Data ini untuk header dan footer)
$settings_result = $conn->query("SELECT setting_key, setting_value FROM settings");
$site_settings = [];
if ($settings_result) {
    while ($row = $settings_result->fetch_assoc()) {
        $site_settings[$row['setting_key']] = $row['setting_value'];
    }
}
$menuItems = []; // Menu tidak diperlukan di halaman ini

// --- Logika Pencarian Siswa ---
$student_found = false;
$search_error = '';
$selected_student = null;
$student_payments = [];
$student_arrears = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!empty($_POST['nis']) && !empty($_POST['dob']) && !empty($_POST['mother_name'])) {
        $nis = $conn->real_escape_string($_POST['nis']);
        $dob = $_POST['dob'];
        $mother_name = $conn->real_escape_string($_POST['mother_name']);

        // Cari siswa berdasarkan 3 kriteria
        $stmt = $conn->prepare("SELECT s.id, s.nis, s.name, c.name as class_name, s.dob, s.father_name, s.mother_name FROM students s LEFT JOIN classes c ON s.class_id = c.id WHERE s.nis = ? AND s.dob = ? AND s.mother_name = ?");
        $stmt->bind_param("sss", $nis, $dob, $mother_name);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 1) {
            $student_found = true;
            $selected_student = $result->fetch_assoc();

            // Ambil riwayat pembayaran
            $stmt_payments = $conn->prepare("SELECT p.payment_date, pt.name as payment_type, p.amount, p.note FROM payments p JOIN payment_types pt ON p.payment_type_id = pt.id WHERE p.student_nis = ? ORDER BY p.payment_date DESC");
            $stmt_payments->bind_param("s", $nis);
            $stmt_payments->execute();
            $payments_result = $stmt_payments->get_result();
            while($row = $payments_result->fetch_assoc()) {
                $student_payments[] = $row;
            }
            $stmt_payments->close();
            
            // Logika untuk mencari tanggungan (simulasi)
            $student_arrears[] = ['type' => 'Uang Gedung', 'note' => 'Sisa Cicilan', 'amount' => 1500000];

        } else {
            $search_error = "Data siswa tidak ditemukan atau informasi yang dimasukkan salah.";
        }
        $stmt->close();
    } else {
        $search_error = "Semua kolom wajib diisi.";
    }
}

// Memuat template header
include 'templates/header.php';
?>

<!-- Main Content Area -->
<main class="container mx-auto px-4 sm:px-6 py-8">
    <div class="max-w-4xl mx-auto">
        <!-- Search Section -->
        <div class="bg-white p-6 md:p-8 rounded-xl shadow-md text-center border-t-4 border-green-600">
            <h1 class="text-2xl md:text-3xl font-bold text-gray-800">Lacak Status Pembayaran</h1>
            <p class="text-gray-500 mt-2">Masukkan data siswa untuk melihat riwayat dan tanggungan.</p>
            <form id="search-form" method="POST" action="monitoring-pembayaran.php" class="mt-6 max-w-lg mx-auto space-y-4">
                <div>
                    <label for="nis-input" class="sr-only">NIS</label>
                    <input type="text" name="nis" id="nis-input" placeholder="Masukkan NIS" required class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-green-500 focus:border-green-500 text-center">
                </div>
                <div>
                    <label for="dob-input" class="block text-left text-sm font-medium text-gray-500 mb-1">Tanggal Lahir</label>
                    <input type="date" name="dob" id="dob-input" required class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-green-500 focus:border-green-500 text-center text-gray-500">
                </div>
                <div>
                    <label for="mother-name-input" class="sr-only">Nama Ibu Kandung</label>
                    <input type="text" name="mother_name" id="mother-name-input" placeholder="Masukkan Nama Ibu Kandung" required class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-green-500 focus:border-green-500 text-center">
                </div>
                <button type="submit" class="w-full bg-green-600 text-white font-semibold px-6 py-3 rounded-lg hover:bg-green-700 flex items-center justify-center space-x-2">
                    <i data-lucide="search" class="w-5 h-5"></i>
                    <span>Lacak Pembayaran</span>
                </button>
            </form>
            <?php if (!empty($search_error)): ?>
            <p class="text-red-600 mt-4 text-sm"><?php echo $search_error; ?></p>
            <?php endif; ?>
        </div>

        <!-- Results Section (Hidden by default) -->
        <?php if ($student_found): ?>
        <div id="results-container" class="mt-8 space-y-8">
            <!-- Student Profile -->
            <div class="bg-white p-6 rounded-xl shadow-md">
                <h2 class="text-xl font-semibold text-gray-800 mb-4">Profil Siswa</h2>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 text-sm">
                    <div>
                        <p class="text-gray-500">Nama Lengkap</p>
                        <p class="font-bold text-lg"><?php echo htmlspecialchars($selected_student['name']); ?></p>
                    </div>
                    <div>
                        <p class="text-gray-500">NIS</p>
                        <p class="font-bold text-lg"><?php echo htmlspecialchars($selected_student['nis']); ?></p>
                    </div>
                    <div>
                        <p class="text-gray-500">Kelas</p>
                        <p class="font-bold text-lg"><?php echo htmlspecialchars($selected_student['class_name']); ?></p>
                    </div>
                </div>
            </div>

            <!-- Payment History -->
            <div class="bg-white p-6 rounded-xl shadow-md">
                <h2 class="text-xl font-semibold text-gray-800 mb-4">Riwayat Pembayaran</h2>
                <div class="overflow-x-auto">
                    <table class="w-full text-left responsive-table">
                        <thead>
                            <tr class="bg-gray-50 border-b">
                                <th class="p-4 font-semibold text-gray-600">Tanggal</th>
                                <th class="p-4 font-semibold text-gray-600">Jenis Pembayaran</th>
                                <th class="p-4 font-semibold text-gray-600">Keterangan</th>
                                <th class="p-4 font-semibold text-gray-600 text-right">Jumlah</th>
                            </tr>
                        </thead>
                        <tbody id="history-table-body">
                            <?php if (!empty($student_payments)): ?>
                                <?php foreach ($student_payments as $payment): ?>
                                <tr class="border-b">
                                    <td data-label="Tanggal"><?php echo date('d M Y', strtotime($payment['payment_date'])); ?></td>
                                    <td data-label="Jenis Pembayaran" class="font-medium"><?php echo htmlspecialchars($payment['payment_type']); ?></td>
                                    <td data-label="Keterangan" class="text-gray-600"><?php echo htmlspecialchars($payment['note']); ?></td>
                                    <td data-label="Jumlah" class="font-semibold">Rp <?php echo number_format($payment['amount']); ?></td>
                                </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr><td colspan="4" class="p-4 text-center text-gray-500">Tidak ada riwayat pembayaran.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Outstanding Bills -->
            <div class="bg-white p-6 rounded-xl shadow-md">
                <h2 class="text-xl font-semibold text-gray-800 mb-4">Tanggungan</h2>
                <div class="overflow-x-auto">
                    <table class="w-full text-left responsive-table">
                        <thead>
                            <tr class="bg-gray-50 border-b">
                                <th class="p-4 font-semibold text-gray-600">Jenis Pembayaran</th>
                                <th class="p-4 font-semibold text-gray-600">Keterangan</th>
                                <th class="p-4 font-semibold text-gray-600 text-right">Jumlah</th>
                            </tr>
                        </thead>
                        <tbody id="bills-table-body">
                           <?php if (!empty($student_arrears)): ?>
                                <?php foreach ($student_arrears as $arrear): ?>
                                <tr class="border-b">
                                    <td data-label="Jenis Pembayaran" class="font-medium"><?php echo htmlspecialchars($arrear['type']); ?></td>
                                    <td data-label="Keterangan" class="text-gray-600"><?php echo htmlspecialchars($arrear['note']); ?></td>
                                    <td data-label="Jumlah" class="font-semibold text-red-600">Rp <?php echo number_format($arrear['amount']); ?></td>
                                </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr><td colspan="3" class="p-4 text-center text-gray-500">Tidak ada tanggungan saat ini.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <?php endif; ?>
    </div>
</main>

<?php
// Memuat template footer
include 'templates/footer.php';
?>
