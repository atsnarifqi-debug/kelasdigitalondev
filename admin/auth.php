<?php
/**
 * File Otentikasi Admin
 *
 * File ini menangani semua logika yang berkaitan dengan login dan logout admin.
 * - Memverifikasi kredensial pengguna dengan data di database.
 * - Mengatur session saat login berhasil.
 * - Menghancurkan session saat logout.
 */

// Memanggil file konfigurasi utama untuk koneksi database dan session
require_once '../config.php';

// Mengambil aksi dari URL (contoh: auth.php?action=login)
$action = $_GET['action'] ?? '';

/**
 * Logika untuk Proses Login
 */
if ($action === 'login' && $_SERVER["REQUEST_METHOD"] == "POST") {
    // Pastikan email dan password tidak kosong
    if (empty($_POST['email']) || empty($_POST['password'])) {
        header("Location: index.php?error=empty");
        exit();
    }

    $email = $_POST['email'];
    $password = $_POST['password'];

    // Gunakan prepared statement untuk keamanan dari SQL Injection
    $stmt = $conn->prepare("SELECT id, name, password, role, avatar_url FROM admins WHERE email = ?");
    if ($stmt === false) {
        // Penanganan error jika prepare statement gagal
        error_log("Prepare statement failed: " . $conn->error);
        header("Location: index.php?error=dberror");
        exit();
    }

    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 1) {
        $user = $result->fetch_assoc();

        // Verifikasi password yang di-hash dengan password_verify()
        // Ini adalah cara yang aman untuk membandingkan password.
        // Catatan: Password di database.sql adalah 'password' yang sudah di-hash.
        if (password_verify($password, $user['password'])) {
            
            // Regenerasi session ID untuk meningkatkan keamanan
            session_regenerate_id(true);

            // Simpan data admin ke dalam session
            $_SESSION['admin_id'] = $user['id'];
            $_SESSION['admin_name'] = $user['name'];
            $_SESSION['admin_role'] = $user['role'];
            $_SESSION['admin_avatar'] = $user['avatar_url'];

            // Arahkan ke halaman dashboard utama admin
            header("Location: dashboard.php");
            exit();
        }
    }
    
    // Jika email atau password salah, kembali ke halaman login dengan pesan error
    header("Location: index.php?error=invalid");
    exit();

} 
/**
 * Logika untuk Proses Logout
 */
elseif ($action === 'logout') {
    // Hapus semua data session
    session_unset();
    session_destroy();

    // Arahkan kembali ke halaman login
    header("Location: index.php");
    exit();
} 
/**
 * Jika tidak ada aksi yang valid atau akses langsung ke file ini
 */
else {
    // Arahkan ke halaman login sebagai tindakan default
    header("Location: index.php");
    exit();
}

$stmt->close();
$conn->close();
?>
