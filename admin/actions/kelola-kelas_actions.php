<?php
// File ini hanya akan dipanggil oleh dashboard.php
// Pastikan config.php sudah dipanggil sebelumnya

// Aksi Tambah Kelas (via POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_class') {
    $new_class_name = $conn->real_escape_string($_POST['class_name']);
    if (!empty($new_class_name)) {
        $stmt = $conn->prepare("INSERT INTO classes (name) VALUES (?)");
        $stmt->bind_param("s", $new_class_name);
        $stmt->execute();
        $stmt->close();
    }
    header("Location: dashboard.php?page=kelola-kelas&status=added");
    exit();
}

// Aksi Hapus Kelas (via GET)
if (isset($_GET['action']) && $_GET['action'] === 'delete_class' && isset($_GET['id'])) {
    $class_id_to_delete = (int)$_GET['id'];
    // Set class_id siswa di kelas ini menjadi NULL sebelum menghapus kelas
    $conn->query("UPDATE students SET class_id = NULL WHERE class_id = $class_id_to_delete");
    
    $stmt = $conn->prepare("DELETE FROM classes WHERE id = ?");
    $stmt->bind_param("i", $class_id_to_delete);
    $stmt->execute();
    $stmt->close();
    header("Location: dashboard.php?page=kelola-kelas&status=deleted");
    exit();
}
