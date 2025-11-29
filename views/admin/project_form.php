<?php
// Function to resize image (Simple, no external lib)
function resizeImage($file, $target, $maxWidth) {
    list($width, $height, $type) = getimagesize($file);
    if ($width > $maxWidth) {
        $ratio = $maxWidth / $width;
        $newWidth = $maxWidth;
        $newHeight = $height * $ratio;

        $src = null;
        if ($type == IMAGETYPE_JPEG) $src = imagecreatefromjpeg($file);
        elseif ($type == IMAGETYPE_PNG) $src = imagecreatefrompng($file);

        if ($src) {
            $dst = imagecreatetruecolor($newWidth, $newHeight);
            // Preserve transparency for PNG
            if ($type == IMAGETYPE_PNG) {
                imagealphablending($dst, false);
                imagesavealpha($dst, true);
            }
            imagecopyresampled($dst, $src, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);

            if ($type == IMAGETYPE_JPEG) imagejpeg($dst, $target, 85); // 85 quality
            elseif ($type == IMAGETYPE_PNG) imagepng($dst, $target, 8); // Compression level

            imagedestroy($src);
            imagedestroy($dst);
            return true;
        }
    }
    return move_uploaded_file($file, $target); // If no resize needed or failed, just move
}

// Handle File Deletion (Individual)
if (isset($_GET['delete_file']) && isset($_GET['type'])) {
    // Basic security check: user must be admin
    // In a real app we might want more granular permission checks or tokens specific to file

    $fileId = (int)$_GET['delete_file'];
    $fileType = $_GET['type']; // 'media' or 'doc'

    $projectId = 0;

    if ($fileType == 'media') {
        $stmt = $pdo->prepare("SELECT project_id, path FROM project_media WHERE id = ?");
        $stmt->execute([$fileId]);
        $file = $stmt->fetch();
        if ($file) {
            if (file_exists(UPLOAD_DIR . $file['path'])) unlink(UPLOAD_DIR . $file['path']);
            $pdo->prepare("DELETE FROM project_media WHERE id = ?")->execute([$fileId]);
            $projectId = $file['project_id'];
        }
    } elseif ($fileType == 'doc') {
        $stmt = $pdo->prepare("SELECT project_id, path FROM project_documents WHERE id = ?");
        $stmt->execute([$fileId]);
        $file = $stmt->fetch();
        if ($file) {
            if (file_exists(UPLOAD_DIR . $file['path'])) unlink(UPLOAD_DIR . $file['path']);
            $pdo->prepare("DELETE FROM project_documents WHERE id = ?")->execute([$fileId]);
            $projectId = $file['project_id'];
        }
    }

    if ($projectId) {
        header("Location: index.php?page=admin_project_form&id=$projectId");
        exit;
    }
}

// Edit Mode
$project = null;
$clients_selected = [];
$existing_photos = [];
$existing_docs = [];

if (isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    $stmt = $pdo->prepare("SELECT * FROM projects WHERE id = ?");
    $stmt->execute([$id]);
    $project = $stmt->fetch();

    if($project) {
        $stmt = $pdo->prepare("SELECT client_id FROM project_clients WHERE project_id = ?");
        $stmt->execute([$id]);
        $clients_selected = $stmt->fetchAll(PDO::FETCH_COLUMN);

        // Fetch existing files
        $stmt = $pdo->prepare("SELECT * FROM project_media WHERE project_id = ?");
        $stmt->execute([$id]);
        $existing_photos = $stmt->fetchAll();

        $stmt = $pdo->prepare("SELECT * FROM project_documents WHERE project_id = ?");
        $stmt->execute([$id]);
        $existing_docs = $stmt->fetchAll();
    }
}

// Handle Form Submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'])) die("Invalid CSRF");

    $name = sanitize($_POST['name']);
    $category_id = $_POST['category_id'];
    $start_date = $_POST['start_date'];
    $end_date = $_POST['end_date'];
    $status = $_POST['status'];
    $budget = str_replace(['.', ','], '', $_POST['budget']); // Clean currency format
    $description = $_POST['description'];
    $locations = sanitize($_POST['locations']);
    $clients = isset($_POST['clients']) ? $_POST['clients'] : [];

    try {
        $pdo->beginTransaction();

        if ($project) {
            // Update
            $sql = "UPDATE projects SET name=?, category_id=?, start_date=?, end_date=?, status=?, budget=?, description=?, locations=? WHERE id=?";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$name, $category_id, $start_date, $end_date, $status, $budget, $description, $locations, $project['id']]);
            $projectId = $project['id'];

            // Update Clients: Delete all and re-insert
            $pdo->prepare("DELETE FROM project_clients WHERE project_id=?")->execute([$projectId]);
        } else {
            // Insert
            $sql = "INSERT INTO projects (name, category_id, start_date, end_date, status, budget, description, locations) VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$name, $category_id, $start_date, $end_date, $status, $budget, $description, $locations]);
            $projectId = $pdo->lastInsertId();
        }

        // Insert Clients
        if (!empty($clients)) {
            $stmt = $pdo->prepare("INSERT INTO project_clients (project_id, client_id) VALUES (?, ?)");
            foreach ($clients as $cid) {
                $stmt->execute([$projectId, $cid]);
            }
        }

        // Handle File Uploads
        $year = date('Y');
        $uploadPath = UPLOAD_DIR . $year . '/' . $projectId . '/';
        if (!is_dir($uploadPath)) {
            mkdir($uploadPath, 0755, true);
            file_put_contents($uploadPath . 'index.php', ''); // Silence
        }

        // Photos
        if (!empty($_FILES['photos']['name'][0])) {
            foreach ($_FILES['photos']['name'] as $key => $filename) {
                if ($_FILES['photos']['error'][$key] == 0) {
                    $tmp = $_FILES['photos']['tmp_name'][$key];
                    $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
                    if (in_array($ext, ['jpg', 'jpeg', 'png'])) {
                        $newFilename = uniqid('img_') . '.' . $ext;
                        $target = $uploadPath . $newFilename;
                        resizeImage($tmp, $target, 1000);
                        $relPath = "$year/$projectId/$newFilename";
                        $pdo->prepare("INSERT INTO project_media (project_id, filename, path) VALUES (?, ?, ?)")
                            ->execute([$projectId, $filename, $relPath]);
                    }
                }
            }
        }

        // Documents
        if (!empty($_FILES['docs']['name'][0])) {
            foreach ($_FILES['docs']['name'] as $key => $filename) {
                 if ($_FILES['docs']['error'][$key] == 0) {
                    $tmp = $_FILES['docs']['tmp_name'][$key];
                    $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
                    if (in_array($ext, ['pdf', 'docx', 'xlsx'])) {
                        $newFilename = uniqid('doc_') . '.' . $ext;
                        $target = $uploadPath . $newFilename;
                        move_uploaded_file($tmp, $target);
                        $relPath = "$year/$projectId/$newFilename";
                        $pdo->prepare("INSERT INTO project_documents (project_id, filename, path) VALUES (?, ?, ?)")
                            ->execute([$projectId, $filename, $relPath]);
                    }
                 }
            }
        }

        $pdo->commit();
        // Redirect to same page to show updates
        header("Location: index.php?page=admin_project_form&id=$projectId");
        exit;

    } catch (Exception $e) {
        $pdo->rollBack();
        $error = "Error: " . $e->getMessage();
    }
}

// Fetch Options
$clients_list = $pdo->query("SELECT * FROM clients ORDER BY name ASC")->fetchAll();
$categories_list = $pdo->query("SELECT * FROM categories ORDER BY name ASC")->fetchAll();

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title><?= $project ? 'Edit' : 'Tambah' ?> Project</title>
    <link href="../assets/css/bootstrap.min.css" rel="stylesheet">
    <script>
        function formatBudget(input) {
            let value = input.value.replace(/\D/g, '');
            input.value = new Intl.NumberFormat('id-ID').format(value);
        }
    </script>
</head>
<body>
    <?php include 'navbar_admin.php'; ?>
    <div class="container mt-4 mb-5">
        <h2><?= $project ? 'Edit' : 'Tambah' ?> Project</h2>
        <?php if(isset($error)): ?><div class="alert alert-danger"><?= $error ?></div><?php endif; ?>

        <form method="POST" enctype="multipart/form-data">
            <input type="hidden" name="csrf_token" value="<?= generate_csrf_token() ?>">

            <div class="mb-3">
                <label>Nama Project</label>
                <input type="text" name="name" class="form-control" required value="<?= $project['name'] ?? '' ?>">
            </div>

            <div class="row">
                <div class="col-md-6 mb-3">
                    <label>Kategori</label>
                    <select name="category_id" class="form-select" required>
                        <option value="">Pilih Kategori</option>
                        <?php foreach($categories_list as $cat): ?>
                            <option value="<?= $cat['id'] ?>" <?= ($project && $project['category_id'] == $cat['id']) ? 'selected' : '' ?>><?= $cat['name'] ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-6 mb-3">
                    <label>Status</label>
                    <select name="status" class="form-select" required>
                        <option value="Direncanakan" <?= ($project && $project['status'] == 'Direncanakan') ? 'selected' : '' ?>>Direncanakan</option>
                        <option value="Berjalan" <?= ($project && $project['status'] == 'Berjalan') ? 'selected' : '' ?>>Berjalan</option>
                        <option value="Selesai" <?= ($project && $project['status'] == 'Selesai') ? 'selected' : '' ?>>Selesai</option>
                    </select>
                </div>
            </div>

            <div class="mb-3">
                <label>Client (Dinas / Kementerian)</label>
                <select name="clients[]" class="form-select" multiple size="5" required>
                    <?php foreach($clients_list as $client): ?>
                        <option value="<?= $client['id'] ?>" <?= in_array($client['id'], $clients_selected) ? 'selected' : '' ?>>
                            <?= htmlspecialchars($client['name']) ?> (<?= ucfirst($client['type']) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
                <small class="text-muted">Tahan CTRL (Windows) atau CMD (Mac) untuk memilih lebih dari satu.</small>
            </div>

            <div class="mb-3">
                <label>Lokasi Project</label>
                <input type="text" name="locations" class="form-control" placeholder="Contoh: Jakarta Pusat, Bandung, Surabaya" value="<?= $project['locations'] ?? '' ?>">
            </div>

            <div class="row">
                <div class="col-md-4 mb-3">
                    <label>Start Date</label>
                    <input type="date" name="start_date" class="form-control" value="<?= $project['start_date'] ?? '' ?>">
                </div>
                <div class="col-md-4 mb-3">
                    <label>End Date</label>
                    <input type="date" name="end_date" class="form-control" value="<?= $project['end_date'] ?? '' ?>">
                </div>
                <div class="col-md-4 mb-3">
                    <label>Anggaran (Rp)</label>
                    <input type="text" name="budget" class="form-control" onkeyup="formatBudget(this)" value="<?= isset($project['budget']) ? number_format($project['budget'], 0, ',', '.') : '' ?>">
                </div>
            </div>

            <div class="mb-3">
                <label>Deskripsi Lengkap</label>
                <textarea name="description" class="form-control" rows="5"><?= $project['description'] ?? '' ?></textarea>
            </div>

            <div class="card p-3 mb-3 bg-light">
                <h5>Dokumentasi & Dokumen</h5>

                <?php if ($project): ?>
                <div class="mb-4">
                    <h6>Foto Saat Ini:</h6>
                    <div class="row g-2">
                        <?php foreach($existing_photos as $ph): ?>
                        <div class="col-md-2 position-relative text-center">
                            <img src="../uploads/<?= $ph['path'] ?>" class="img-thumbnail" style="height: 100px; object-fit: cover;">
                            <a href="index.php?page=admin_project_form&delete_file=<?= $ph['id'] ?>&type=media" class="btn btn-danger btn-sm w-100 mt-1" onclick="return confirm('Hapus foto ini?')">Hapus</a>
                        </div>
                        <?php endforeach; ?>
                        <?php if(empty($existing_photos)) echo '<p class="text-muted small">Belum ada foto.</p>'; ?>
                    </div>

                    <h6 class="mt-3">Dokumen Saat Ini:</h6>
                     <ul class="list-group mb-2">
                        <?php foreach($existing_docs as $doc): ?>
                        <li class="list-group-item d-flex justify-content-between align-items-center">
                            <?= htmlspecialchars($doc['filename']) ?>
                            <a href="index.php?page=admin_project_form&delete_file=<?= $doc['id'] ?>&type=doc" class="btn btn-danger btn-sm" onclick="return confirm('Hapus dokumen ini?')">Hapus</a>
                        </li>
                        <?php endforeach; ?>
                         <?php if(empty($existing_docs)) echo '<p class="text-muted small">Belum ada dokumen.</p>'; ?>
                    </ul>
                </div>
                <?php endif; ?>

                <div class="mb-3">
                    <label>Upload Foto Baru (JPG/PNG)</label>
                    <input type="file" name="photos[]" class="form-control" multiple accept=".jpg,.jpeg,.png">
                    <small class="text-muted">Max 1000px</small>
                </div>

                <div class="mb-3">
                    <label>Upload Dokumen Baru (PDF/DOCX/XLSX)</label>
                    <input type="file" name="docs[]" class="form-control" multiple accept=".pdf,.docx,.xlsx">
                </div>
            </div>

            <button type="submit" class="btn btn-primary w-100 btn-lg"><?= $project ? 'Simpan Perubahan' : 'Buat Project' ?></button>
        </form>
    </div>
    <script src="../assets/js/bootstrap.bundle.min.js"></script>
</body>
</html>
