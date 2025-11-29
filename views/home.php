<?php
// Filters
$where = "1=1";
$params = [];

// Search
if (!empty($_GET['q'])) {
    $where .= " AND (p.name LIKE ? OR p.description LIKE ?)";
    $params[] = "%" . $_GET['q'] . "%";
    $params[] = "%" . $_GET['q'] . "%";
}

// Filter Client
if (!empty($_GET['client'])) {
    // Join with project_clients
    // Subquery is cleaner for dynamic WHERE
    $where .= " AND p.id IN (SELECT project_id FROM project_clients WHERE client_id = ?)";
    $params[] = $_GET['client'];
}

// Filter Year
if (!empty($_GET['year'])) {
    $where .= " AND YEAR(p.start_date) = ?";
    $params[] = $_GET['year'];
}

// Pagination
$page_num = isset($_GET['p']) ? (int)$_GET['p'] : 1;
$limit = 9;
$offset = ($page_num - 1) * $limit;

// Count
$stmt = $pdo->prepare("SELECT COUNT(*) FROM projects p WHERE $where");
$stmt->execute($params);
$total = $stmt->fetchColumn();
$pages = ceil($total / $limit);

// Fetch Data
$sql = "SELECT p.*, c.name as category_name,
        (SELECT path FROM project_media pm WHERE pm.project_id = p.id LIMIT 1) as thumbnail
        FROM projects p
        LEFT JOIN categories c ON p.category_id = c.id
        WHERE $where
        ORDER BY p.start_date DESC
        LIMIT $limit OFFSET $offset";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$projects = $stmt->fetchAll();

// Fetch Filters Data
$clients = $pdo->query("SELECT * FROM clients ORDER BY name ASC")->fetchAll();
$years = $pdo->query("SELECT DISTINCT YEAR(start_date) as year FROM projects WHERE start_date IS NOT NULL ORDER BY year DESC")->fetchAll();

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PT Iname Utama - Portofolio</title>
    <link href="../assets/css/bootstrap.min.css" rel="stylesheet">
    <style>
        .project-card img {
            height: 200px;
            object-fit: cover;
        }
        .hero {
            background: linear-gradient(rgba(0,0,0,0.7), rgba(0,0,0,0.7)), url('https://source.unsplash.com/random/1600x400/?building,construction');
            background-size: cover;
            color: white;
            padding: 80px 0;
            text-align: center;
            margin-bottom: 40px;
        }
    </style>
</head>
<body>
    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark sticky-top">
        <div class="container">
            <a class="navbar-brand fw-bold" href="index.php">PT INAME UTAMA</a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navFront">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navFront">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item"><a class="nav-link active" href="index.php">Project</a></li>
                    <li class="nav-item"><a class="nav-link" href="index.php?page=about">Tentang Kami</a></li>
                    <li class="nav-item"><a class="nav-link" href="index.php?page=login">Login</a></li>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Hero -->
    <div class="hero">
        <div class="container">
            <h1 class="display-4 fw-bold">PT Iname Utama</h1>
            <p class="lead">Solusi Konsultan Terpercaya untuk Pembangunan Negeri</p>
        </div>
    </div>

    <div class="container mb-5">
        <!-- Search & Filter -->
        <div class="card p-4 mb-4 shadow-sm">
            <form method="GET" action="index.php">
                <div class="row g-3">
                    <div class="col-md-4">
                        <input type="text" name="q" class="form-control" placeholder="Cari project..." value="<?= htmlspecialchars($_GET['q'] ?? '') ?>">
                    </div>
                    <div class="col-md-3">
                        <select name="client" class="form-select">
                            <option value="">Semua Client</option>
                            <?php foreach($clients as $c): ?>
                                <option value="<?= $c['id'] ?>" <?= (isset($_GET['client']) && $_GET['client'] == $c['id']) ? 'selected' : '' ?>><?= $c['name'] ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <select name="year" class="form-select">
                            <option value="">Semua Tahun</option>
                            <?php foreach($years as $y): ?>
                                <option value="<?= $y['year'] ?>" <?= (isset($_GET['year']) && $_GET['year'] == $y['year']) ? 'selected' : '' ?>><?= $y['year'] ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <button type="submit" class="btn btn-primary w-100">Filter</button>
                    </div>
                </div>
            </form>
        </div>

        <!-- Project Grid -->
        <div class="row">
            <?php if(count($projects) > 0): ?>
                <?php foreach($projects as $p): ?>
                <div class="col-md-4 mb-4">
                    <div class="card h-100 project-card shadow-sm">
                        <?php if($p['thumbnail']): ?>
                            <img src="<?= '../uploads/' . $p['thumbnail'] ?>" class="card-img-top" alt="<?= htmlspecialchars($p['name']) ?>">
                        <?php else: ?>
                            <div class="d-flex align-items-center justify-content-center bg-secondary text-white" style="height: 200px;">
                                No Image
                            </div>
                        <?php endif; ?>
                        <div class="card-body d-flex flex-column">
                            <h5 class="card-title text-truncate"><?= htmlspecialchars($p['name']) ?></h5>
                            <p class="card-text text-muted small mb-2">
                                <i class="bi bi-tag"></i> <?= htmlspecialchars($p['category_name']) ?> |
                                <i class="bi bi-calendar"></i> <?= $p['start_date'] ? date('Y', strtotime($p['start_date'])) : '-' ?>
                            </p>
                            <p class="card-text text-truncate"><?= substr(strip_tags($p['description']), 0, 100) ?>...</p>
                            <a href="index.php?page=detail&id=<?= $p['id'] ?>" class="btn btn-outline-primary mt-auto stretched-link">Lihat Detail</a>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="col-12 text-center py-5">
                    <h3 class="text-muted">Tidak ada project ditemukan.</h3>
                </div>
            <?php endif; ?>
        </div>

        <!-- Pagination -->
        <?php if ($pages > 1): ?>
        <nav class="mt-4">
            <ul class="pagination justify-content-center">
                <?php
                    // Preserve filters in pagination links
                    $query = $_GET;
                ?>
                <?php for ($i = 1; $i <= $pages; $i++): ?>
                    <?php $query['p'] = $i; ?>
                    <li class="page-item <?= $i == $page_num ? 'active' : '' ?>">
                        <a class="page-link" href="index.php?<?= http_build_query($query) ?>"><?= $i ?></a>
                    </li>
                <?php endfor; ?>
            </ul>
        </nav>
        <?php endif; ?>
    </div>

    <footer class="bg-dark text-white text-center py-3 mt-auto">
        <small>&copy; <?= date('Y') ?> PT Iname Utama. All rights reserved.</small>
    </footer>

    <script src="../assets/js/bootstrap.bundle.min.js"></script>
</body>
</html>
