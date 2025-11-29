<?php
if (!isSuperAdmin()) {
    die("Akses Ditolak. Hanya Super Admin.");
}

// Add Category
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_cat'])) {
    if (!verify_csrf_token($_POST['csrf_token'])) die("Invalid CSRF");
    $name = sanitize($_POST['name']);
    try {
        $stmt = $pdo->prepare("INSERT INTO categories (name) VALUES (?)");
        $stmt->execute([$name]);
    } catch (PDOException $e) {
        $error = "Gagal menambah kategori (Mungkin duplikat).";
    }
}

// Delete
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $stmt = $pdo->prepare("DELETE FROM categories WHERE id = ?");
    $stmt->execute([$id]);
    header("Location: index.php?page=admin_categories");
    exit;
}

$stmt = $pdo->query("SELECT * FROM categories ORDER BY name ASC");
$categories = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Kelola Kategori</title>
    <link href="../assets/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
    <?php include 'navbar_admin.php'; ?>
    <div class="container mt-4">
        <h2>Kelola Kategori Project</h2>
        <?php if(isset($error)): ?><div class="alert alert-danger"><?= $error ?></div><?php endif; ?>

        <div class="card mb-4">
            <div class="card-body">
                <form method="POST" class="d-flex gap-2">
                    <input type="hidden" name="csrf_token" value="<?= generate_csrf_token() ?>">
                    <input type="text" name="name" class="form-control" placeholder="Nama Kategori Baru" required>
                    <button type="submit" name="add_cat" class="btn btn-primary">Tambah</button>
                </form>
            </div>
        </div>

        <table class="table table-bordered">
            <thead><tr><th>Nama Kategori</th><th>Aksi</th></tr></thead>
            <tbody>
                <?php foreach ($categories as $c): ?>
                <tr>
                    <td><?= htmlspecialchars($c['name']) ?></td>
                    <td><a href="index.php?page=admin_categories&delete=<?= $c['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Hapus?')">Hapus</a></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <script src="../assets/js/bootstrap.bundle.min.js"></script>
</body>
</html>
