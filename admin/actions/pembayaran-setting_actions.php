<?php
// File ini hanya akan dipanggil oleh dashboard.php
// Pastikan config.php sudah dipanggil sebelumnya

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
        foreach ($applicable_classes as $class_level) {
            $stmt_class->bind_param("is", $type_id, $class_level);
            $stmt_class->execute();
        }
        $stmt_class->close();
    }
    
    header("Location: dashboard.php?page=pembayaran-setting&status=success");
    exit();
}

// Aksi untuk Tahun Ajaran
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_academic_year') {
    $year_name = $conn->real_escape_string($_POST['year_name']);
    if (!empty($year_name)) {
        $stmt = $conn->prepare("INSERT INTO academic_years (year_name) VALUES (?)");
        $stmt->bind_param("s", $year_name);
        $stmt->execute();
        $stmt->close();
    }
    header("Location: dashboard.php?page=pembayaran-setting&tab=academic-years");
    exit();
}

if (isset($_GET['action'])) {
    if ($_GET['action'] === 'delete_academic_year' && isset($_GET['id'])) {
        $year_id = (int)$_GET['id'];
        $stmt = $conn->prepare("DELETE FROM academic_years WHERE id = ?");
        $stmt->bind_param("i", $year_id);
        $stmt->execute();
        $stmt->close();
        header("Location: dashboard.php?page=pembayaran-setting&tab=academic-years");
        exit();
    }
    if ($_GET['action'] === 'set_active_year' && isset($_GET['id'])) {
        $year_id = (int)$_GET['id'];
        // Set semua menjadi tidak aktif dulu
        $conn->query("UPDATE academic_years SET is_active = 0");
        // Aktifkan yang dipilih
        $stmt = $conn->prepare("UPDATE academic_years SET is_active = 1 WHERE id = ?");
        $stmt->bind_param("i", $year_id);
        $stmt->execute();
        $stmt->close();
        header("Location: dashboard.php?page=pembayaran-setting&tab=academic-years");
        exit();
    }
}
