<?php
// File ini hanya akan dipanggil oleh dashboard.php
// Pastikan config.php sudah dipanggil sebelumnya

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
