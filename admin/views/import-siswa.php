<?php
// Pastikan config.php sudah dipanggil dan user memiliki hak akses
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
if (!isset($_SESSION['admin_id']) || !in_array($_SESSION['admin_role'], ['Super Admin', 'Admin Keuangan'])) {
    include '403.php'; // Halaman akses ditolak
    exit();
}

$import_message = '';
$import_status = '';

// --- [PERBAIKAN] Logika untuk memproses file CSV ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['import_file'])) {
    if ($_FILES['import_file']['error'] == 0) {
        $file_tmp_path = $_FILES['import_file']['tmp_name'];
        $file_name = $_FILES['import_file']['name'];
        $file_extension = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));

        if ($file_extension === 'csv') {
            try {
                $conn->begin_transaction();
                
                $stmt = $conn->prepare("INSERT INTO students (nis, name, class_id, gender, dob, father_name, mother_name, entry_year) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
                
                $rowCount = 0;
                if (($handle = fopen($file_tmp_path, "r")) !== FALSE) {
                    fgetcsv($handle); // Lewati baris header

                    while (($data = fgetcsv($handle, 1000, ",")) !== FALSE) {
                        $nis = $data[0];
                        $name = $data[1];
                        $className = $data[2];
                        $gender = $data[3];
                        $dob = date('Y-m-d', strtotime($data[4]));
                        $fatherName = $data[5];
                        $motherName = $data[6];
                        $entryYear = (int)$data[7];

                        // Dapatkan class_id dari nama kelas
                        $class_stmt = $conn->prepare("SELECT id FROM classes WHERE name = ?");
                        $class_stmt->bind_param("s", $className);
                        $class_stmt->execute();
                        $class_res = $class_stmt->get_result();
                        $class_id = $class_res ? $class_res->fetch_assoc()['id'] : null;
                        $class_stmt->close();

                        if ($nis && $name && $class_id) {
                            $stmt->bind_param("ssissssi", $nis, $name, $class_id, $gender, $dob, $fatherName, $motherName, $entryYear);
                            $stmt->execute();
                            $rowCount++;
                        }
                    }
                    fclose($handle);
                }
                
                $stmt->close();
                $conn->commit();
                
                $import_status = 'success';
                $import_message = "Berhasil mengimpor {$rowCount} data siswa baru.";

            } catch (Exception $e) {
                $conn->rollback();
                $import_status = 'error';
                $import_message = "Terjadi kesalahan saat memproses file: " . $e->getMessage();
            }
        } else {
            $import_status = 'error';
            $import_message = "Format file tidak valid. Harap unggah file .csv";
        }
    } else {
        $import_status = 'error';
        $import_message = "Gagal mengunggah file. Silakan coba lagi.";
    }
}
?>

<main class="flex-1 p-6 md:p-8 overflow-y-auto">
    <div class="max-w-4xl mx-auto">
        <div class="bg-white p-8 rounded-xl shadow-md">
            <h2 class="text-xl font-semibold text-gray-800 mb-6">Import Data Siswa</h2>
            
            <?php if ($import_message): ?>
                <div class="<?php echo $import_status === 'success' ? 'bg-green-100 border-green-500 text-green-700' : 'bg-red-100 border-red-500 text-red-700'; ?> border-l-4 p-4 mb-6" role="alert">
                    <p><?php echo $import_message; ?></p>
                </div>
            <?php endif; ?>

            <div class="space-y-6">
                <div class="bg-blue-50 border border-blue-200 p-4 rounded-lg">
                    <h3 class="font-semibold text-blue-800">Langkah 1: Unduh Template</h3>
                    <p class="text-sm text-blue-700 mt-1">Unduh template yang sudah disediakan untuk memastikan format data sesuai. Jangan mengubah nama kolom.</p>
                    <button id="download-template-btn" class="mt-3 inline-block bg-blue-600 text-white font-semibold py-2 px-4 rounded-lg hover:bg-blue-700 text-sm">
                        <i data-lucide="download" class="inline-block w-4 h-4 mr-1"></i>
                        Unduh Template CSV
                    </button>
                </div>

                <div class="bg-green-50 border border-green-200 p-4 rounded-lg">
                    <h3 class="font-semibold text-green-800">Langkah 2: Unggah File</h3>
                    <p class="text-sm text-green-700 mt-1">Pilih file CSV (.csv) yang sudah Anda isi sesuai dengan template.</p>
                    <form id="import-form" method="POST" enctype="multipart/form-data" class="mt-3">
                        <label for="import-file-upload" class="w-full flex items-center justify-center px-4 py-2 border border-gray-300 rounded-lg shadow-sm text-sm font-medium text-gray-700 bg-white hover:bg-gray-50 cursor-pointer">
                            <i data-lucide="upload-cloud" class="w-5 h-5 mr-2"></i>
                            <span>Pilih File CSV</span>
                        </label>
                        <input id="import-file-upload" name="import_file" type="file" class="sr-only" accept=".csv">
                        <p id="import-file-name" class="text-xs text-gray-800 font-semibold mt-2 text-center"></p>
                        <div class="flex justify-end pt-4">
                            <button type="submit" class="bg-green-600 text-white font-semibold py-2 px-6 rounded-lg hover:bg-green-700">Proses Import</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</main>

<script>
    const downloadTemplateBtn = document.getElementById('download-template-btn');
    const importFileUpload = document.getElementById('import-file-upload');
    const importFileName = document.getElementById('import-file-name');

    downloadTemplateBtn.addEventListener('click', () => {
        const headers = ["NIS", "Nama Lengkap", "Kelas", "Jenis Kelamin", "Tanggal Lahir (YYYY-MM-DD)", "Nama Ayah", "Nama Ibu", "Tahun Masuk"];
        const exampleRow = ["10239128", "Nama Siswa Contoh", "X Multimedia 1", "Laki-laki", "2008-01-15", "Nama Ayah Contoh", "Nama Ibu Contoh", "2024"];
        
        let csvContent = "data:text/csv;charset=utf-8," 
            + headers.join(",") + "\n" 
            + exampleRow.join(",") + "\n";

        const encodedUri = encodeURI(csvContent);
        const link = document.createElement("a");
        link.setAttribute("href", encodedUri);
        link.setAttribute("download", "template_import_siswa.csv");
        document.body.appendChild(link);
        link.click();
        document.body.removeChild(link);
    });

    importFileUpload.addEventListener('change', () => {
        if (importFileUpload.files.length > 0) {
            importFileName.textContent = `File terpilih: ${importFileUpload.files[0].name}`;
        }
    });
</script>
