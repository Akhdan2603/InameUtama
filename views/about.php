<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Tentang Kami - PT Iname Utama</title>
    <link href="../assets/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
        <div class="container">
            <a class="navbar-brand fw-bold" href="index.php">PT INAME UTAMA</a>
            <div class="navbar-nav ms-auto">
                <a class="nav-link" href="index.php">Project</a>
                <a class="nav-link active" href="#">Tentang Kami</a>
            </div>
        </div>
    </nav>

    <div class="container mt-5 mb-5">
        <div class="row mb-5">
            <div class="col-md-6">
                <h2 class="mb-4">Profil Perusahaan</h2>
                <p>PT Iname Utama adalah perusahaan konsultan yang bergerak di bidang konstruksi, manajemen proyek, dan pengembangan infrastruktur. Berdiri sejak tahun 2010, kami telah dipercaya oleh berbagai instansi pemerintah dan swasta untuk menangani proyek-proyek strategis di seluruh Indonesia.</p>
                <p>Kami berkomitmen untuk memberikan solusi terbaik dengan mengutamakan kualitas, ketepatan waktu, dan efisiensi anggaran.</p>
            </div>
            <div class="col-md-6">
                 <!-- Placeholder for Company Image -->
                 <div class="bg-secondary text-white d-flex align-items-center justify-content-center rounded" style="height: 300px;">
                    Foto Gedung / Kantor
                 </div>
            </div>
        </div>

        <div class="row mb-5 text-center">
            <div class="col-md-6">
                <div class="card h-100 border-primary">
                    <div class="card-body">
                        <h3 class="card-title text-primary">Visi</h3>
                        <p class="card-text">Menjadi perusahaan konsultan terdepan yang berkontribusi nyata dalam pembangunan infrastruktur nasional dengan standar kualitas internasional.</p>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="card h-100 border-success">
                    <div class="card-body">
                        <h3 class="card-title text-success">Misi</h3>
                        <ul class="text-start">
                            <li>Memberikan layanan konsultasi yang profesional dan terpercaya.</li>
                            <li>Mengembangkan sumber daya manusia yang kompeten dan berintegritas.</li>
                            <li>Menerapkan teknologi terkini dalam setiap perencanaan dan pengawasan proyek.</li>
                            <li>Menjaga kepuasan klien melalui hasil kerja yang optimal.</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>

        <div class="mb-5">
            <h3 class="mb-4">Struktur Organisasi</h3>
             <!-- Placeholder for Org Chart -->
             <div class="bg-light border d-flex align-items-center justify-content-center p-5 rounded">
                <div class="text-center">
                    <h5>Direktur Utama</h5>
                    <div class="my-3">|</div>
                    <div class="d-flex gap-5 justify-content-center">
                        <div>
                            <h5>Manajer Teknik</h5>
                            <div>Staff Ahli</div>
                        </div>
                        <div>
                            <h5>Manajer Keuangan</h5>
                            <div>Staff Admin</div>
                        </div>
                    </div>
                </div>
             </div>
             <small class="text-muted text-center d-block mt-2">*Bagan organisasi dapat diganti dengan gambar di file about.php</small>
        </div>

        <div class="mb-5">
            <h3 class="mb-3">Legalitas Perusahaan</h3>
            <ul class="list-group">
                <li class="list-group-item"><strong>Nomor Induk Berusaha (NIB):</strong> 1234567890123</li>
                <li class="list-group-item"><strong>SIUP:</strong> 503/0001/SIUP/2010</li>
                <li class="list-group-item"><strong>NPWP:</strong> 01.234.567.8-901.000</li>
                <li class="list-group-item"><strong>Sertifikat Badan Usaha (SBU):</strong> Konstruksi Umum</li>
            </ul>
        </div>

        <div class="card bg-dark text-white">
            <div class="card-body text-center p-5">
                <h3>Hubungi Kami</h3>
                <p class="lead">Siap membantu kebutuhan proyek Anda.</p>
                <div class="row mt-4">
                    <div class="col-md-4">
                        <h5>Alamat</h5>
                        <p>Jl. Contoh No. 123, Jakarta Selatan</p>
                    </div>
                    <div class="col-md-4">
                        <h5>Email</h5>
                        <p>info@inameutama.co.id</p>
                    </div>
                    <div class="col-md-4">
                        <h5>Telepon</h5>
                        <p>(021) 1234-5678</p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <footer class="bg-dark text-white text-center py-3">
        <small>&copy; <?= date('Y') ?> PT Iname Utama</small>
    </footer>
    <script src="../assets/js/bootstrap.bundle.min.js"></script>
</body>
</html>
