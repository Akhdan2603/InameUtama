<?php
require_once '../config/koneksi.php';

// Stats
$stmt = $pdo->query("SELECT COUNT(*) FROM projects");
$total_projects = $stmt->fetchColumn();

$stmt = $pdo->query("SELECT COUNT(*) FROM clients");
$total_clients = $stmt->fetchColumn();

// Recent Projects
$stmt = $pdo->query("SELECT * FROM projects ORDER BY created_at DESC LIMIT 5");
$recent_projects = $stmt->fetchAll();

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Admin</title>
    <link href="../assets/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
        <div class="container-fluid">
            <a class="navbar-brand" href="#">Admin Panel</a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav me-auto">
                    <li class="nav-item"><a class="nav-link active" href="index.php?page=dashboard">Dashboard</a></li>
                    <li class="nav-item"><a class="nav-link" href="index.php?page=admin_projects">Project</a></li>
                    <li class="nav-item"><a class="nav-link" href="index.php?page=admin_clients">Client</a></li>
                    <li class="nav-item"><a class="nav-link" href="index.php?page=admin_categories">Kategori</a></li>
                    <?php if(isSuperAdmin()): ?>
                        <li class="nav-item"><a class="nav-link" href="index.php?page=admin_users">User Admin</a></li>
                    <?php endif; ?>
                </ul>
                <div class="d-flex text-white align-items-center">
                    <span class="me-3">Halo, <?= $_SESSION['username'] ?> (<?= $_SESSION['role'] ?>)</span>
                    <a href="index.php?page=logout" class="btn btn-outline-danger btn-sm">Logout</a>
                </div>
            </div>
        </div>
    </nav>

    <div class="container mt-4">
        <h2>Dashboard</h2>
        <div class="row mt-4">
            <div class="col-md-6">
                <div class="card bg-primary text-white mb-3">
                    <div class="card-body">
                        <h5 class="card-title">Total Project</h5>
                        <p class="card-text display-4"><?= $total_projects ?></p>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="card bg-success text-white mb-3">
                    <div class="card-body">
                        <h5 class="card-title">Total Client</h5>
                        <p class="card-text display-4"><?= $total_clients ?></p>
                    </div>
                </div>
            </div>
        </div>

        <h4 class="mt-4">5 Project Terbaru</h4>
        <table class="table table-striped">
            <thead>
                <tr>
                    <th>Nama Project</th>
                    <th>Status</th>
                    <th>Tanggal Dibuat</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($recent_projects as $p): ?>
                <tr>
                    <td><?= htmlspecialchars($p['name']) ?></td>
                    <td><?= htmlspecialchars($p['status']) ?></td>
                    <td><?= $p['created_at'] ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <script src="../assets/js/bootstrap.bundle.min.js"></script>
</body>
</html>
