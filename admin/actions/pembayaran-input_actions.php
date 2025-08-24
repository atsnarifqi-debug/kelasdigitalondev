<?php
// File ini hanya akan dipanggil oleh dashboard.php
// Pastikan config.php sudah dipanggil sebelumnya

// Aksi Tambah Pembayaran (via POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['form_type']) && $_POST['form_type'] === 'payment') {
    $student_nis = $_POST['student_nis'];
    $payment_type_id = (int)$_POST['payment_type'];
    $amount = (float)$_POST['amount'];
    $payment_date = $_POST['payment_date'];
    $payment_method = $_POST['payment_method'];
    $note = $_POST['note'] ?? '';
    $admin_id = $_SESSION['admin_id'];

    // --- [PERBAIKAN] Validasi dan Logika Pembayaran ---

    // 1. Ambil detail jenis pembayaran dari database
    $type_stmt = $conn->prepare("SELECT * FROM payment_types WHERE id = ?");
    $type_stmt->bind_param("i", $payment_type_id);
    $type_stmt->execute();
    $payment_type_details = $type_stmt->get_result()->fetch_assoc();
    $type_stmt->close();

    if (!$payment_type_details) {
        header("Location: dashboard.php?page=pembayaran-input&error=invalid_type");
        exit();
    }

    // 2. Cek duplikasi pembayaran (Logika Baru)
    $is_duplicate = false;
    
    // Case 1: Pembayaran Bulanan (SPP) atau Periodik non-cicilan
    if (($payment_type_details['type'] === 'Bulanan' && !empty($_POST['bulan'])) || ($payment_type_details['type'] === 'Periodik' && $payment_type_details['can_installment'] == 0 && !empty($_POST['periode']))) {
        $note_prefix = ($payment_type_details['type'] === 'Bulanan') ? "Pembayaran bulan " . $_POST['bulan'] : "Pembayaran untuk " . $_POST['periode'];
        
        $check_stmt = $conn->prepare("SELECT id FROM payments WHERE student_nis = ? AND payment_type_id = ? AND note LIKE ?");
        $search_note = $note_prefix . '%';
        $check_stmt->bind_param("sis", $student_nis, $payment_type_id, $search_note);
        $check_stmt->execute();
        if ($check_stmt->get_result()->num_rows > 0) {
            $is_duplicate = true;
        }
        $check_stmt->close();
    }
    
    // Case 2: Pembayaran yang bisa dicicil (Periodik) atau Sekali Bayar
    elseif ($payment_type_details['can_installment'] == 1 || $payment_type_details['type'] === 'Sekali Bayar') {
        $total_paid_stmt = $conn->prepare("SELECT SUM(amount) as total_paid FROM payments WHERE student_nis = ? AND payment_type_id = ?");
        $total_paid_stmt->bind_param("si", $student_nis, $payment_type_id);
        $total_paid_stmt->execute();
        $total_paid = $total_paid_stmt->get_result()->fetch_assoc()['total_paid'] ?? 0;
        $total_paid_stmt->close();

        // Dianggap duplikat hanya jika total tagihan sudah lunas atau terlampaui
        if ($total_paid >= $payment_type_details['default_amount']) {
            $is_duplicate = true;
        }
    }

    if ($is_duplicate) {
        header("Location: dashboard.php?page=pembayaran-input&error=duplicate");
        exit();
    }

    // 3. Menambahkan periode ke dalam keterangan
    $final_note = $note;
    if (!empty($_POST['bulan'])) {
        $final_note = "Pembayaran bulan " . $_POST['bulan'] . ". " . $note;
    } elseif (!empty($_POST['periode'])) {
        $final_note = "Pembayaran untuk " . $_POST['periode'] . ". " . $note;
    }

    // 4. Simpan pembayaran ke database
    $stmt = $conn->prepare("INSERT INTO payments (student_nis, payment_type_id, amount, payment_date, note, created_by) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("sidssi", $student_nis, $payment_type_id, $amount, $payment_date, $final_note, $admin_id);
    $stmt->execute();
    $payment_id = $conn->insert_id;
    $stmt->close();

    // 5. Ambil data lengkap untuk ditampilkan di modal sukses
    $success_data_query = $conn->prepare("
        SELECT p.id, s.name as student_name, s.nis as student_nis, c.name as class_name, pt.name as payment_type, p.amount, p.payment_date, p.note, p.created_at 
        FROM payments p 
        JOIN students s ON p.student_nis = s.nis 
        JOIN payment_types pt ON p.payment_type_id = pt.id
        LEFT JOIN classes c ON s.class_id = c.id
        WHERE p.id = ?
    ");
    $success_data_query->bind_param("i", $payment_id);
    $success_data_query->execute();
    $last_payment_data = $success_data_query->get_result()->fetch_assoc();
    $success_data_query->close();

    // 6. Hitung sisa tagihan jika bisa dicicil
    if ($payment_type_details['can_installment'] == 1) {
        $total_paid_stmt = $conn->prepare("SELECT SUM(amount) as total_paid FROM payments WHERE student_nis = ? AND payment_type_id = ?");
        $total_paid_stmt->bind_param("si", $student_nis, $payment_type_id);
        $total_paid_stmt->execute();
        $total_paid = $total_paid_stmt->get_result()->fetch_assoc()['total_paid'] ?? 0;
        $total_paid_stmt->close();

        $remaining_balance = $payment_type_details['default_amount'] - $total_paid;

        if ($remaining_balance <= 0) {
            $last_payment_data['payment_status'] = 'LUNAS';
            $last_payment_data['remaining_balance'] = 0;
        } else {
            $last_payment_data['payment_status'] = 'CICILAN';
            $last_payment_data['remaining_balance'] = $remaining_balance;
        }
    }

    $_SESSION['last_payment_success'] = $last_payment_data;

    header("Location: dashboard.php?page=pembayaran-input");
    exit();
}
