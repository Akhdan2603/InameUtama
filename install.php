<?php
session_start();

// Security Check: If installed, block access.
if (file_exists('config/database.php')) {
    die("Aplikasi sudah terinstall. Hapus file <b>config/database.php</b> jika ingin menginstall ulang.");
}

// Handling Setup
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $db_host = $_POST['db_host'];
    $db_name = $_POST['db_name'];
    $db_user = $_POST['db_user'];
    $db_pass = $_POST['db_pass'];

    try {
        // Connect without DB first
        $pdo = new PDO("mysql:host=$db_host", $db_user, $db_pass);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

        // Try to create database (might fail on shared hosting like InfinityFree)
        try {
            $pdo->exec("CREATE DATABASE IF NOT EXISTS `$db_name`");
        } catch (PDOException $e) {
            // Ignore access denied for CREATE DB, assume user created it already via cPanel
        }

        // Select Database
        $pdo->exec("USE `$db_name`");

        // --- Create Tables ---

        // 1. Users (Admins)
        $pdo->exec("CREATE TABLE IF NOT EXISTS users (
            id INT AUTO_INCREMENT PRIMARY KEY,
            username VARCHAR(50) NOT NULL UNIQUE,
            password VARCHAR(255) NOT NULL,
            role ENUM('admin', 'super_admin') NOT NULL DEFAULT 'admin',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )");

        // 2. Categories
        $pdo->exec("CREATE TABLE IF NOT EXISTS categories (
            id INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(100) NOT NULL UNIQUE
        )");

        // 3. Clients
        $pdo->exec("CREATE TABLE IF NOT EXISTS clients (
            id INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(255) NOT NULL,
            type ENUM('kementerian', 'dinas', 'swasta', 'lainnya') NOT NULL DEFAULT 'dinas',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )");

        // 4. Projects
        $pdo->exec("CREATE TABLE IF NOT EXISTS projects (
            id INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(255) NOT NULL,
            category_id INT,
            start_date DATE,
            end_date DATE,
            status ENUM('Selesai', 'Berjalan', 'Direncanakan') NOT NULL,
            budget DECIMAL(15, 2),
            description TEXT,
            locations TEXT, -- Comma separated or JSON
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL
        )");

        // 5. Project Clients (Many-to-Many)
        $pdo->exec("CREATE TABLE IF NOT EXISTS project_clients (
            project_id INT,
            client_id INT,
            PRIMARY KEY (project_id, client_id),
            FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE,
            FOREIGN KEY (client_id) REFERENCES clients(id) ON DELETE CASCADE
        )");

        // 6. Project Media (Photos)
        $pdo->exec("CREATE TABLE IF NOT EXISTS project_media (
            id INT AUTO_INCREMENT PRIMARY KEY,
            project_id INT,
            filename VARCHAR(255) NOT NULL,
            path VARCHAR(255) NOT NULL,
            uploaded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE
        )");

         // 7. Project Documents (PDF/Doc)
         $pdo->exec("CREATE TABLE IF NOT EXISTS project_documents (
            id INT AUTO_INCREMENT PRIMARY KEY,
            project_id INT,
            filename VARCHAR(255) NOT NULL,
            path VARCHAR(255) NOT NULL,
            uploaded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE
        )");

        // --- Seeding ---

        // Super Admin
        $passHash = password_hash('admin123', PASSWORD_DEFAULT); // Default password
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE username = 'admin'");
        $stmt->execute();
        if ($stmt->fetchColumn() == 0) {
            $stmt = $pdo->prepare("INSERT INTO users (username, password, role) VALUES (?, ?, ?)");
            $stmt->execute(['admin', $passHash, 'super_admin']);
        }

        // Categories
        $categories = ['Konstruksi', 'Konsultansi', 'IT & Software', 'Pengadaan Barang', 'Studi Kelayakan'];
        $stmt = $pdo->prepare("INSERT IGNORE INTO categories (name) VALUES (?)");
        foreach ($categories as $cat) {
            $stmt->execute([$cat]);
        }

        // Ministries (Sample)
        $ministries = [
            'Kementerian Dalam Negeri',
            'Kementerian Luar Negeri',
            'Kementerian Pertahanan',
            'Kementerian Agama',
            'Kementerian Keuangan',
            'Kementerian Pendidikan, Kebudayaan, Riset, dan Teknologi',
            'Kementerian Kesehatan',
            'Kementerian Sosial',
            'Kementerian Ketenagakerjaan',
            'Kementerian Perindustrian',
            'Kementerian Perdagangan',
            'Kementerian Energi dan Sumber Daya Mineral',
            'Kementerian Pekerjaan Umum dan Perumahan Rakyat',
            'Kementerian Perhubungan',
            'Kementerian Komunikasi dan Informatika',
            'Kementerian Pertanian',
            'Kementerian Lingkungan Hidup dan Kehutanan',
            'Kementerian Kelautan dan Perikanan',
            'Kementerian Desa, Pembangunan Daerah Tertinggal, dan Transmigrasi',
            'Kementerian Agraria dan Tata Ruang'
        ];
        $stmt = $pdo->prepare("INSERT IGNORE INTO clients (name, type) VALUES (?, 'kementerian')");
        foreach ($ministries as $min) {
            $stmt->execute([$min]);
        }

        // Provincial Dinas Sample (Admin can add more)
        $dinas = [
            'Dinas Pekerjaan Umum Provinsi DKI Jakarta',
            'Dinas Pendidikan Provinsi Jawa Barat',
            'Dinas Kesehatan Provinsi Jawa Tengah',
            'Dinas Perhubungan Provinsi Jawa Timur'
        ];
        $stmt = $pdo->prepare("INSERT IGNORE INTO clients (name, type) VALUES (?, 'dinas')");
        foreach ($dinas as $d) {
            $stmt->execute([$d]);
        }

        // Write config file
        $configContent = "<?php\n";
        $configContent .= "define('DB_HOST', '$db_host');\n";
        $configContent .= "define('DB_NAME', '$db_name');\n";
        $configContent .= "define('DB_USER', '$db_user');\n";
        $configContent .= "define('DB_PASS', '$db_pass');\n";

        file_put_contents('config/database.php', $configContent);

        $success = "Instalasi berhasil! <br><strong>PENTING: Demi keamanan, silakan hapus file 'install.php' sekarang juga.</strong><br><br><a href='public/index.php?page=login' class='btn btn-success'>Login Sekarang</a>";

    } catch (PDOException $e) {
        $error = "Database Error: " . $e->getMessage() . "<br><small>Pastikan Anda sudah membuat Database di cPanel InfinityFree jika menggunakan hosting tersebut.</small>";
    } catch (Exception $e) {
        $error = "Error: " . $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Installer - PT Iname Utama</title>
    <link href="assets/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
    <div class="container mt-5">
        <div class="card mx-auto" style="max-width: 500px;">
            <div class="card-header bg-primary text-white">
                <h4>Installer Website</h4>
            </div>
            <div class="card-body">
                <?php if (isset($success)): ?>
                    <div class="alert alert-success"><?= $success ?></div>
                <?php elseif (isset($error)): ?>
                    <div class="alert alert-danger"><?= $error ?></div>
                <?php endif; ?>

                <?php if (!isset($success)): ?>
                <form method="POST">
                    <div class="mb-3">
                        <label>Database Host</label>
                        <input type="text" name="db_host" class="form-control" value="localhost" required>
                    </div>
                    <div class="mb-3">
                        <label>Database Name</label>
                        <input type="text" name="db_name" class="form-control" required>
                        <small class="text-muted">Buat database di InfinityFree dulu (Menu MySQL Databases).</small>
                    </div>
                    <div class="mb-3">
                        <label>Database User</label>
                        <input type="text" name="db_user" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label>Database Password</label>
                        <input type="text" name="db_pass" class="form-control">
                    </div>
                    <button type="submit" class="btn btn-primary w-100">Install & Buat Tabel</button>
                </form>
                <?php endif; ?>
            </div>
        </div>
    </div>
</body>
</html>
