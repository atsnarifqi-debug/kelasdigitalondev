<?php
// Pastikan config.php sudah dipanggil dan user adalah Super Admin atau Admin Keuangan
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
if (!isset($_SESSION['admin_id']) || !in_array($_SESSION['admin_role'], ['Super Admin', 'Admin Keuangan'])) {
    include '403.php'; // Halaman akses ditolak
    exit();
}

// --- [FUNGSI BARU] Mengambil Data Dinamis dari Database ---

// 1. Mengambil Total Siswa
$total_siswa_result = $conn->query("SELECT COUNT(id) as total FROM students");
$total_siswa = $total_siswa_result->fetch_assoc()['total'] ?? 0;

// 2. Mengambil Pemasukan Bulan Ini
$current_month = date('m');
$current_year = date('Y');
$pemasukan_query = $conn->prepare("SELECT SUM(amount) as total FROM payments WHERE MONTH(payment_date) = ? AND YEAR(payment_date) = ?");
$pemasukan_query->bind_param("ss", $current_month, $current_year);
$pemasukan_query->execute();
$pemasukan_bulan_ini = $pemasukan_query->get_result()->fetch_assoc()['total'] ?? 0;
$pemasukan_query->close();

// 3. Mengambil Data Siswa Menunggak (Simulasi Sederhana)
// Logika ini bisa sangat kompleks, tergantung aturan bisnis.
// Untuk saat ini, kita hitung siswa yang belum bayar SPP bulan ini (asumsi payment_type_id 1 adalah SPP).
$tunggakan_query = $conn->query("SELECT COUNT(DISTINCT s.id) as total FROM students s WHERE s.nis NOT IN (SELECT student_nis FROM payments WHERE MONTH(payment_date) = '$current_month' AND YEAR(payment_date) = '$current_year' AND payment_type_id = 1)");
$siswa_menunggak = $tunggakan_query->fetch_assoc()['total'] ?? 0;

// 4. Data Grafik Pemasukan 6 Bulan Terakhir
$chart_labels = [];
$chart_data = [];
for ($i = 5; $i >= 0; $i--) {
    $month = date('m', strtotime("-$i months"));
    $year = date('Y', strtotime("-$i months"));
    $month_name = date('M', strtotime("-$i months"));
    
    $chart_labels[] = $month_name;
    
    $stmt = $conn->prepare("SELECT SUM(amount) as total FROM payments WHERE MONTH(payment_date) = ? AND YEAR(payment_date) = ?");
    $stmt->bind_param("ss", $month, $year);
    $stmt->execute();
    $result = $stmt->get_result()->fetch_assoc();
    $chart_data[] = ($result['total'] ?? 0) / 1000000; // Dalam juta
    $stmt->close();
}

// Data Tanggal & Waktu
$current_date = date('l, d F Y');
$current_time = date('H:i:s');
?>
<main class="flex-1 p-6 md:p-8 overflow-y-auto">
    <!-- Summary Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
        <div class="bg-white p-6 rounded-xl shadow-md text-center border-t-4 border-blue-500">
            <div class="bg-blue-100 inline-block p-3 rounded-full mb-2">
                <i data-lucide="users" class="w-7 h-7 text-blue-600"></i>
            </div>
            <p class="text-2xl font-bold text-gray-800"><?php echo number_format($total_siswa); ?></p>
            <p class="text-sm text-gray-500 mt-1">Total Siswa</p>
        </div>
        <div class="bg-white p-6 rounded-xl shadow-md text-center border-t-4 border-green-500">
            <div class="bg-green-100 inline-block p-3 rounded-full mb-2">
                <i data-lucide="wallet" class="w-7 h-7 text-green-600"></i>
            </div>
            <p class="text-2xl font-bold text-gray-800">Rp <?php echo number_format($pemasukan_bulan_ini / 1000000, 1); ?>jt</p>
            <p class="text-sm text-gray-500 mt-1">Pemasukan Bulan Ini</p>
        </div>
        <div class="bg-white p-6 rounded-xl shadow-md text-center border-t-4 border-yellow-500">
            <div class="bg-yellow-100 inline-block p-3 rounded-full mb-2">
                <i data-lucide="user-x" class="w-7 h-7 text-yellow-600"></i>
            </div>
            <p class="text-2xl font-bold text-gray-800"><?php echo number_format($siswa_menunggak); ?></p>
            <p class="text-sm text-gray-500 mt-1">Siswa Menunggak</p>
        </div>
        <div class="bg-white p-6 rounded-xl shadow-md text-center border-t-4 border-purple-500">
            <div class="bg-purple-100 inline-block p-3 rounded-full mb-2">
                <i data-lucide="calendar-clock" class="w-7 h-7 text-purple-600"></i>
            </div>
            <p id="current-date" class="text-base font-bold text-gray-800"><?php echo $current_date; ?></p>
            <p id="current-time" class="text-sm text-gray-500 mt-1">Pukul <?php echo $current_time; ?></p>
        </div>
    </div>

    <!-- Main Dashboard Grid -->
    <div class="mt-8 grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="lg:col-span-2 space-y-6">
            <!-- Grafik Pemasukan Bulanan -->
            <div class="bg-white p-6 rounded-xl shadow-md">
                <h2 class="text-xl font-semibold text-gray-800 mb-4">Grafik Pemasukan 6 Bulan Terakhir</h2>
                <div class="h-80">
                    <canvas id="incomeChart"></canvas>
                </div>
            </div>
        </div>
        <div class="lg:col-span-1 space-y-6">
            <!-- Siswa Perlu Perhatian -->
            <div class="bg-white p-6 rounded-xl shadow-md">
                <h2 class="text-xl font-semibold text-gray-800 mb-4">Siswa Perlu Perhatian</h2>
                <ul class="space-y-4">
                    <li class="flex items-center justify-between">
                        <div>
                            <p class="font-medium text-gray-800">Eka Saputra</p>
                            <p class="text-sm text-gray-500">Tunggakan: 2 Bulan</p>
                        </div>
                        <p class="font-semibold text-red-600">Rp 1.000.000</p>
                    </li>
                </ul>
            </div>
        </div>
    </div>
</main>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
    // Grafik Pemasukan
    const incomeCtx = document.getElementById('incomeChart');
    if (incomeCtx) {
        new Chart(incomeCtx, {
            type: 'bar',
            data: {
                labels: <?php echo json_encode($chart_labels); ?>,
                datasets: [{
                    label: 'Pemasukan (dalam Juta Rp)',
                    data: <?php echo json_encode($chart_data); ?>,
                    backgroundColor: 'rgba(59, 130, 246, 0.5)',
                    borderColor: 'rgba(59, 130, 246, 1)',
                    borderWidth: 1,
                    borderRadius: 8,
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: { 
                    y: { 
                        beginAtZero: true,
                        ticks: {
                            callback: function(value) {
                                return `Rp ${value}jt`;
                            }
                        }
                    } 
                },
                plugins: { legend: { display: false } }
            }
        });
    }

    // Update Waktu
    const timeEl = document.getElementById('current-time');
    setInterval(() => {
        const now = new Date();
        timeEl.textContent = "Pukul " + now.toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit', second: '2-digit' }).replace(/\./g, ':');
    }, 1000);
</script>
