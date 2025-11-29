<?php
if (!isset($_GET['id'])) {
    header("Location: index.php");
    exit;
}
$id = (int)$_GET['id'];

// Fetch Project
$stmt = $pdo->prepare("SELECT p.*, c.name as category_name FROM projects p LEFT JOIN categories c ON p.category_id = c.id WHERE p.id = ?");
$stmt->execute([$id]);
$project = $stmt->fetch();

if (!$project) {
    echo "Project tidak ditemukan.";
    exit;
}

// Fetch Clients
$stmt = $pdo->prepare("SELECT c.name FROM clients c JOIN project_clients pc ON c.id = pc.client_id WHERE pc.project_id = ?");
$stmt->execute([$id]);
$clients = $stmt->fetchAll(PDO::FETCH_COLUMN);

// Fetch Media
$stmt = $pdo->prepare("SELECT * FROM project_media WHERE project_id = ?");
$stmt->execute([$id]);
$photos = $stmt->fetchAll();

// Fetch Documents
$stmt = $pdo->prepare("SELECT * FROM project_documents WHERE project_id = ?");
$stmt->execute([$id]);
$docs = $stmt->fetchAll();

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($project['name']) ?> - PT Iname Utama</title>
    <link href="../assets/css/bootstrap.min.css" rel="stylesheet">
    <style>
        .carousel-item img {
            height: 500px;
            object-fit: contain;
            background-color: #f8f9fa;
        }
        .info-label { font-weight: bold; color: #555; }
    </style>
</head>
<body>
    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
        <div class="container">
            <a class="navbar-brand fw-bold" href="index.php">PT INAME UTAMA</a>
            <div class="navbar-nav ms-auto">
                <a class="nav-link" href="index.php">Kembali ke List</a>
            </div>
        </div>
    </nav>

    <div class="container mt-4 mb-5">
        <h2 class="mb-3"><?= htmlspecialchars($project['name']) ?></h2>

        <div class="row">
            <!-- Left Column: Gallery & Info -->
            <div class="col-lg-8">
                <!-- Carousel -->
                <?php if (count($photos) > 0): ?>
                <div id="projectCarousel" class="carousel slide mb-4 bg-secondary rounded" data-bs-ride="false"> <!-- Manual slide -->
                    <div class="carousel-inner">
                        <?php foreach($photos as $index => $photo): ?>
                        <div class="carousel-item <?= $index == 0 ? 'active' : '' ?>">
                            <img src="<?= '../uploads/' . $photo['path'] ?>" class="d-block w-100" alt="Dokumentasi" data-bs-toggle="modal" data-bs-target="#lightboxModal" onclick="setLightbox(this.src)">
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <?php if (count($photos) > 1): ?>
                    <button class="carousel-control-prev" type="button" data-bs-target="#projectCarousel" data-bs-slide="prev">
                        <span class="carousel-control-prev-icon" aria-hidden="true"></span>
                    </button>
                    <button class="carousel-control-next" type="button" data-bs-target="#projectCarousel" data-bs-slide="next">
                        <span class="carousel-control-next-icon" aria-hidden="true"></span>
                    </button>
                    <?php endif; ?>
                </div>
                <p class="text-center text-muted small"><i class="bi bi-zoom-in"></i> Klik gambar untuk memperbesar</p>
                <?php else: ?>
                    <div class="alert alert-secondary">Tidak ada foto dokumentasi.</div>
                <?php endif; ?>

                <!-- Description -->
                <div class="card mb-4">
                    <div class="card-body">
                        <h4 class="card-title">Deskripsi Project</h4>
                        <div class="card-text"><?= nl2br(htmlspecialchars($project['description'])) ?></div>
                    </div>
                </div>

                <!-- Documents List -->
                 <?php if (count($docs) > 0): ?>
                <div class="card mb-4">
                    <div class="card-header">Dokumen Project</div>
                    <ul class="list-group list-group-flush">
                        <?php foreach($docs as $doc): ?>
                        <li class="list-group-item d-flex justify-content-between align-items-center">
                            <span><?= htmlspecialchars($doc['filename']) ?></span>
                            <div>
                                <a href="<?= '../uploads/' . $doc['path'] ?>" class="btn btn-sm btn-outline-secondary" target="_blank">View</a>
                                <a href="<?= '../uploads/' . $doc['path'] ?>" class="btn btn-sm btn-primary" download>Download</a>
                            </div>
                        </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
                <?php endif; ?>
            </div>

            <!-- Right Column: Details -->
            <div class="col-lg-4">
                <div class="card shadow-sm mb-4">
                    <div class="card-header bg-primary text-white">Detail Informasi</div>
                    <div class="card-body">
                        <div class="mb-3">
                            <span class="d-block info-label">Client</span>
                            <span><?= !empty($clients) ? implode(', ', $clients) : '-' ?></span>
                        </div>
                        <div class="mb-3">
                            <span class="d-block info-label">Kategori</span>
                            <span><?= htmlspecialchars($project['category_name']) ?></span>
                        </div>
                        <div class="mb-3">
                            <span class="d-block info-label">Lokasi</span>
                            <span><?= htmlspecialchars($project['locations'] ?? '-') ?></span>
                        </div>
                        <div class="mb-3">
                            <span class="d-block info-label">Status</span>
                            <span class="badge bg-<?= $project['status'] == 'Selesai' ? 'success' : 'warning' ?>"><?= $project['status'] ?></span>
                        </div>
                        <div class="mb-3">
                            <span class="d-block info-label">Tanggal</span>
                            <span><?= $project['start_date'] ?> s/d <?= $project['end_date'] ?? 'Sekarang' ?></span>
                        </div>
                        <div class="mb-3">
                            <span class="d-block info-label">Anggaran</span>
                            <span>Rp <?= number_format($project['budget'], 0, ',', '.') ?></span>
                        </div>

                        <a href="index.php?page=generate_pdf&id=<?= $project['id'] ?>" class="btn btn-danger w-100 mt-3">Download CV Project (PDF)</a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <footer class="bg-dark text-white text-center py-3">
        <small>&copy; <?= date('Y') ?> PT Iname Utama</small>
    </footer>

    <!-- Lightbox Modal -->
    <div class="modal fade" id="lightboxModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-centered">
            <div class="modal-content bg-transparent border-0">
                <div class="modal-body text-center p-0">
                    <img id="lightboxImg" src="" class="img-fluid" style="max-height: 90vh;">
                    <button type="button" class="btn-close btn-close-white position-absolute top-0 end-0 m-3" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
            </div>
        </div>
    </div>

    <script src="../assets/js/bootstrap.bundle.min.js"></script>
    <script>
        function setLightbox(src) {
            document.getElementById('lightboxImg').src = src;
        }
    </script>
</body>
</html>
