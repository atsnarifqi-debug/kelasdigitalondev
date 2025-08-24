<?php
// File ini hanya akan dipanggil oleh dashboard.php
// Pastikan config.php sudah dipanggil sebelumnya

// Aksi Proses Naik Kelas (via POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'promote_class') {
    $from_class_id = (int)$_POST['from_class'];
    $to_class_target = $_POST['to_class'];

    if ($from_class_id) {
        if ($to_class_target === 'lulus') {
            // Logika untuk meluluskan siswa (menghapus dari database)
            $stmt = $conn->prepare("DELETE FROM students WHERE class_id = ?");
            $stmt->bind_param("i", $from_class_id);
            $stmt->execute();
            $stmt->close();
        } else {
            // Logika untuk menaikkan kelas
            $to_class_id = (int)$to_class_target;
            $stmt = $conn->prepare("UPDATE students SET class_id = ? WHERE class_id = ?");
            $stmt->bind_param("ii", $to_class_id, $from_class_id);
            $stmt->execute();
            $stmt->close();
        }
    }
    
    header("Location: dashboard.php?page=naik-kelas&status=success");
    exit();
}
