<?php
// Delete Logic
if (isset($_GET['delete'])) {
    if (!verify_csrf_token($_GET['csrf_token'] ?? '')) die("Invalid CSRF");

    $id = (int)$_GET['delete'];

    // Get Files to delete
    $media = $pdo->prepare("SELECT path FROM project_media WHERE project_id = ?");
    $media->execute([$id]);
    foreach ($media->fetchAll() as $m) {
        if (file_exists(UPLOAD_DIR . $m['path'])) unlink(UPLOAD_DIR . $m['path']);
    }

    $docs = $pdo->prepare("SELECT path FROM project_documents WHERE project_id = ?");
    $docs->execute([$id]);
    foreach ($docs->fetchAll() as $d) {
         if (file_exists(UPLOAD_DIR . $d['path'])) unlink(UPLOAD_DIR . $d['path']);
    }

    // Try to remove folder
    // The folder path is uploads/<Year>/<ID>. We need to know the year.
    // Usually we don't store year in project table but we can infer or just check.
    // Actually our DB path stores "2024/15/file.jpg".
    // We can try to clean up empty directories if we want, but it's risky.
    // Standard delete from DB cascades (ON DELETE CASCADE)

    $pdo->prepare("DELETE FROM projects WHERE id = ?")->execute([$id]);
    header("Location: index.php?page=admin_projects");
    exit;
}

// Pagination
$page_num = isset($_GET['p']) ? (int)$_GET['p'] : 1;
$limit = 10;
$offset = ($page_num - 1) * $limit;

$stmt = $pdo->query("SELECT COUNT(*) FROM projects");
$total = $stmt->fetchColumn();
$pages = ceil($total / $limit);

$stmt = $pdo->prepare("SELECT p.*, c.name as category_name FROM projects p LEFT JOIN categories c ON p.category_id = c.id ORDER BY p.created_at DESC LIMIT $limit OFFSET $offset");
$stmt->execute();
$projects = $stmt->fetchAll();

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>List Project</title>
    <link href="../assets/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
    <?php include 'navbar_admin.php'; ?>
    <div class="container mt-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2>Daftar Project</h2>
            <a href="index.php?page=admin_project_form" class="btn btn-primary">+ Tambah Project</a>
        </div>

        <table class="table table-bordered table-hover">
            <thead>
                <tr>
                    <th>Nama Project</th>
                    <th>Kategori</th>
                    <th>Status</th>
                    <th>Tahun</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach($projects as $p): ?>
                <tr>
                    <td><?= htmlspecialchars($p['name']) ?></td>
                    <td><?= htmlspecialchars($p['category_name']) ?></td>
                    <td>
                        <span class="badge bg-<?= $p['status'] == 'Selesai' ? 'success' : ($p['status'] == 'Berjalan' ? 'warning' : 'secondary') ?>">
                            <?= $p['status'] ?>
                        </span>
                    </td>
                    <td><?= $p['start_date'] ? date('Y', strtotime($p['start_date'])) : '-' ?></td>
                    <td>
                        <a href="index.php?page=admin_project_form&id=<?= $p['id'] ?>" class="btn btn-sm btn-info text-white">Edit</a>
                        <a href="index.php?page=admin_projects&delete=<?= $p['id'] ?>&csrf_token=<?= generate_csrf_token() ?>" class="btn btn-sm btn-danger" onclick="return confirm('Yakin hapus project ini beserta semua filenya?')">Hapus</a>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <!-- Pagination -->
        <?php if ($pages > 1): ?>
        <nav>
            <ul class="pagination">
                <?php for ($i = 1; $i <= $pages; $i++): ?>
                <li class="page-item <?= $i == $page_num ? 'active' : '' ?>">
                    <a class="page-link" href="index.php?page=admin_projects&p=<?= $i ?>"><?= $i ?></a>
                </li>
                <?php endfor; ?>
            </ul>
        </nav>
        <?php endif; ?>
    </div>
    <script src="../assets/js/bootstrap.bundle.min.js"></script>
</body>
</html>
