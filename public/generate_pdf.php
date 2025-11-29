<?php
require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../lib/fpdf.php';

if (!isset($_GET['id'])) {
    die("ID Project tidak ditemukan.");
}

$id = (int)$_GET['id'];

// Fetch Project Data
$stmt = $pdo->prepare("SELECT p.*, c.name as category_name FROM projects p LEFT JOIN categories c ON p.category_id = c.id WHERE p.id = ?");
$stmt->execute([$id]);
$project = $stmt->fetch();

if (!$project) {
    die("Project tidak ditemukan.");
}

// Fetch Clients
$stmt = $pdo->prepare("SELECT c.name, c.type FROM clients c JOIN project_clients pc ON c.id = pc.client_id WHERE pc.project_id = ?");
$stmt->execute([$id]);
$clients = $stmt->fetchAll();
$clientNames = [];
foreach($clients as $c) $clientNames[] = $c['name'];
$clientString = implode(", ", $clientNames);

// Fetch Media (for validation list only, requirement says "List dokumentasi (nama file saja)")
$stmt = $pdo->prepare("SELECT filename FROM project_media WHERE project_id = ?");
$stmt->execute([$id]);
$mediaFiles = $stmt->fetchAll(PDO::FETCH_COLUMN);

$stmt = $pdo->prepare("SELECT filename FROM project_documents WHERE project_id = ?");
$stmt->execute([$id]);
$docFiles = $stmt->fetchAll(PDO::FETCH_COLUMN);

// --- PDF GENERATION ---

class PDF extends FPDF {
    function Header() {
        // Logo (Placeholder text if no logo file, or draw a shape)
        // Ideally we load a logo.png. Since we don't have one, we use text.
        $this->SetFont('Arial', 'B', 15);
        $this->Cell(0, 10, 'PT INAME UTAMA', 0, 1, 'L');
        $this->SetFont('Arial', '', 10);
        $this->Cell(0, 5, 'Konsultan Konstruksi & Manajemen Proyek', 0, 1, 'L');
        $this->Cell(0, 5, 'Jl. Contoh No. 123, Jakarta Selatan | (021) 1234-5678', 0, 1, 'L');
        $this->Line(10, 30, 200, 30);
        $this->Ln(15);
    }

    function Footer() {
        $this->SetY(-15);
        $this->SetFont('Arial', 'I', 8);
        $this->SetTextColor(128);
        $this->Cell(0, 10, 'PT Iname Utama - Project CV | Halaman ' . $this->PageNo(), 0, 0, 'C');
    }

    function SectionTitle($title) {
        $this->SetFont('Arial', 'B', 12);
        $this->SetFillColor(230, 230, 230);
        $this->Cell(0, 8, $title, 0, 1, 'L', true);
        $this->Ln(2);
    }

    function InfoRow($label, $value) {
        $this->SetFont('Arial', 'B', 10);
        $this->Cell(40, 6, $label, 0, 0);
        $this->SetFont('Arial', '', 10);
        // MultiCell for value if it's long
        $currentX = $this->GetX();
        $currentY = $this->GetY();
        $this->MultiCell(150, 6, ": " . $value);
        // Reset X to start of next line if needed, but MultiCell moves Y.
        // We just need to ensure next row is below.
    }
}

$pdf = new PDF();
$pdf->AddPage();
$pdf->SetTitle('CV Project - ' . $project['name']);

// Title
$pdf->SetFont('Arial', 'B', 16);
$pdf->MultiCell(0, 10, strtoupper($project['name']), 0, 'C');
$pdf->Ln(10);

// Basic Info
$pdf->SectionTitle('DETAIL PROJECT');
$pdf->InfoRow('Client', $clientString);
$pdf->InfoRow('Lokasi', $project['locations']);
$pdf->InfoRow('Kategori', $project['category_name']);
$pdf->InfoRow('Status', $project['status']);
$pdf->InfoRow('Periode', $project['start_date'] . ' s/d ' . ($project['end_date'] ?? 'Sekarang'));
$pdf->InfoRow('Anggaran', 'Rp ' . number_format($project['budget'], 0, ',', '.'));
$pdf->Ln(5);

// Description
$pdf->SectionTitle('DESKRIPSI LENGKAP');
$pdf->SetFont('Arial', '', 10);
$pdf->MultiCell(0, 6, strip_tags($project['description']));
$pdf->Ln(5);

// Documentation List
$pdf->SectionTitle('DAFTAR DOKUMENTASI & FILE');
$pdf->SetFont('Arial', '', 9);
if (count($mediaFiles) > 0) {
    $pdf->Cell(0, 6, 'Foto / Gambar:', 0, 1);
    foreach($mediaFiles as $file) {
        $pdf->Cell(5); // Indent
        $pdf->Cell(0, 6, '- ' . $file, 0, 1);
    }
}
if (count($docFiles) > 0) {
    $pdf->Ln(2);
    $pdf->Cell(0, 6, 'Dokumen:', 0, 1);
    foreach($docFiles as $file) {
         $pdf->Cell(5);
         $pdf->Cell(0, 6, '- ' . $file, 0, 1);
    }
}

$pdf->Output('I', 'CV-Project-' . preg_replace('/[^a-zA-Z0-9]/', '', $project['name']) . '.pdf');
