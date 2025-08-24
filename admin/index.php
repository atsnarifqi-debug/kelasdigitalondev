<?php
// Memanggil file konfigurasi untuk memulai session dan koneksi database
require_once '../config.php';

// Jika admin sudah memiliki sesi (sudah login), langsung arahkan ke dashboard
if (isset($_SESSION['admin_id'])) {
    header("Location: dashboard.php");
    exit();
}

// [FUNGSI BARU] Mengambil pengaturan dari database
$appName = "SI MUDA"; // Nilai default
$appLogo = "https://placehold.co/64x64/3B82F6/FFFFFF?text=SM"; // Logo default

$sql = "SELECT setting_key, setting_value FROM settings WHERE setting_key IN ('appTitle', 'appLogo')";
$result = $conn->query($sql);
if ($result) {
    while ($row = $result->fetch_assoc()) {
        if ($row['setting_key'] == 'appTitle') {
            $appName = $row['setting_value'];
        }
        if ($row['setting_key'] == 'appLogo') {
            // Menggunakan base_url() untuk membuat path absolut dari path relatif
            $appLogo = base_url($row['setting_value']);
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login Admin - <?php echo htmlspecialchars($appName); ?></title>
    
    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    
    <!-- Google Fonts: Inter -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    
    <!-- Lucide Icons -->
    <script src="https://unpkg.com/lucide@latest"></script>
    
    <style>
        body { font-family: 'Inter', sans-serif; }
    </style>
</head>
<body class="bg-gray-50">

    <div class="flex items-center justify-center min-h-screen px-4">
        <div class="w-full max-w-md">
            <div class="bg-white p-8 md:p-10 rounded-xl shadow-lg">
                <div class="text-center mb-8">
                    <img id="app-logo" src="<?php echo htmlspecialchars($appLogo); ?>" alt="Logo Aplikasi" class="w-16 h-16 rounded-xl mx-auto mb-4">
                    <h1 id="login-title" class="text-2xl font-bold text-gray-800">Login Admin <?php echo htmlspecialchars($appName); ?></h1>
                    <p class="text-gray-500 mt-1">Silakan masuk untuk melanjutkan</p>
                </div>

                <form action="auth.php?action=login" method="POST" class="space-y-6">
                    <div>
                        <label for="email" class="block text-sm font-medium text-gray-700">Email</label>
                        <div class="mt-1 relative">
                             <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                <i data-lucide="mail" class="w-5 h-5 text-gray-400"></i>
                            </div>
                            <input id="email" name="email" type="email" autocomplete="email" required class="w-full pl-10 pr-4 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500" placeholder="contoh@email.com">
                        </div>
                    </div>

                    <div>
                        <label for="password" class="block text-sm font-medium text-gray-700">Password</label>
                        <div class="mt-1 relative">
                             <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                <i data-lucide="lock" class="w-5 h-5 text-gray-400"></i>
                            </div>
                            <input id="password" name="password" type="password" autocomplete="current-password" required class="w-full pl-10 pr-4 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500" placeholder="Masukkan password">
                        </div>
                    </div>
                    
                    <?php if(isset($_GET['error'])): ?>
                    <div class="bg-red-100 border-l-4 border-red-500 text-red-700 p-4 rounded-r-lg" role="alert">
                        <p>Email atau password yang Anda masukkan salah.</p>
                    </div>
                    <?php endif; ?>

                    <div>
                        <button type="submit" class="w-full flex justify-center py-3 px-4 border border-transparent rounded-lg shadow-sm text-sm font-medium text-white bg-blue-600 hover:bg-blue-700">
                            Login
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <script>
        lucide.createIcons();
    </script>
</body>
</html>
