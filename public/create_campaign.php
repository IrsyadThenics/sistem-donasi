<?php
/**
 * create_campaign.php
 * Form dan handler untuk penerima membuat campaign
 */
session_start();
require_once '../config/db.php'; // Pastikan path ke db.php sudah benar

// 1. INIALISASI DAN FUNGSI HELPER
// Inisialisasi variabel OCI8 resource. Tidak perlu $stmt_cek karena akan dibebaskan langsung.
$stmt = null; 
$message = ''; 

// Fungsi helper untuk escaping output HTML (Hanya didefinisikan satu kali!)
function esc($s) { 
    return htmlspecialchars($s ?? '', ENT_QUOTES, 'UTF-8'); 
}

// 2. CEK LOGIN DAN AMBIL ID PENERIMA
$username_penerima = $_SESSION['username'] ?? null;

if (!$username_penerima) {
    header('Location: ../auth/login_penerima.php');
    exit;
}

$id_penerima = null;
$sql_cek = "SELECT id_penerima FROM penerima WHERE username = :username";
$stmt_cek = oci_parse($conn, $sql_cek); 

if ($stmt_cek) {
    oci_bind_by_name($stmt_cek, ':username', $username_penerima);
    if (oci_execute($stmt_cek)) {
        if ($row = oci_fetch_assoc($stmt_cek)) {
            $id_penerima = intval($row['ID_PENERIMA']);
        }
    }
    // BEBASKAN $stmt_cek segera setelah selesai digunakan
    oci_free_statement($stmt_cek); 
} else {
    $err = oci_error($conn);
    $message = 'Gagal mempersiapkan query cek penerima: ' . ($err['message'] ?? '');
}


if (!$id_penerima) {
    header('Location: ../auth/login_penerima.php');
    exit;
}


// 3. HANDLE FORM POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $judul = trim($_POST['judul'] ?? '');
    $deskripsi = trim($_POST['deskripsi'] ?? '');
    
    // Pembersihan input numerik
    $target_input = $_POST['target'] ?? 0;
    $dana_terkumpul_input = $_POST['dana_terkumpul'] ?? 0;

    // Mengganti koma dengan titik untuk float/numeric input yang lebih aman
    $target = (float)preg_replace('/[^0-9\.]/', '', str_replace(',', '.', $target_input));
    $dana_terkumpul = (float)preg_replace('/[^0-9\.]/', '', str_replace(',', '.', $dana_terkumpul_input));
    
    $mulai = $_POST['tanggal_mulai'] ?? null;
    $deadline = $_POST['tanggal_deadline'] ?? null;

    // Validasi
    if ($judul === '' || $deskripsi === '' || $target <= 0 || !$mulai || !$deadline) {
        $message = 'Semua field wajib diisi dengan nilai yang valid.';
    } else {
        // Hanya lanjutkan INSERT jika tidak ada error dari upload atau validasi
        if (empty($message) && !$upload_error) { 

            // ============== INSERT INTO DATABASE ==================
            $sql = "
            INSERT INTO campaign (
                id_campaign, id_penerima, judul_campaign, deskripsi, target_dana, 
                dana_terkumpul, tanggal_mulai, tanggal_deadline, status, 
                created_at, updated_at
            ) VALUES (
                seq_campaign.nextval, :id_penerima, :judul, :deskripsi, :target,
                :dana, TO_DATE(:mulai,'YYYY-MM-DD'), TO_DATE(:deadline,'YYYY-MM-DD'),
                'Aktif', SYSDATE, SYSDATE
            )";

            $stmt = oci_parse($conn, $sql);
            
            $bindPoster = $poster_filename ?: null;

            if ($stmt) {
                oci_bind_by_name($stmt, ':id_penerima', $id_penerima);
                oci_bind_by_name($stmt, ':judul', $judul);
                oci_bind_by_name($stmt, ':deskripsi', $deskripsi);
                oci_bind_by_name($stmt, ':target', $target);
                oci_bind_by_name($stmt, ':dana', $dana_terkumpul);
                //oci_bind_by_name($stmt, ':poster', $bindPoster);
                oci_bind_by_name($stmt, ':mulai', $mulai);
                oci_bind_by_name($stmt, ':deadline', $deadline);

                if (@oci_execute($stmt, OCI_NO_AUTO_COMMIT)) {
                    if (oci_commit($conn)) {
                        // SUKSES: Bebaskan statement sebelum redirect
                        oci_free_statement($stmt); 
                        header('Location: crud-campaign.php');
                        exit;
                    } else {
                        $err = oci_error($conn);
                        $message = 'Gagal commit: ' . ($err['message'] ?? '');
                    }
                } else {
                    $err = oci_error($stmt);
                    $message = "Gagal menyimpan data: " . ($err['message'] ?? '');
                }

                // BEBASKAN $stmt jika eksekusi/commit gagal (hanya jika kode mencapai baris ini)
                oci_free_statement($stmt); 
            } else {
                $err = oci_error($conn);
                $message = 'Gagal mempersiapkan query: ' . ($err['message'] ?? '');
            }
        }
    }
}

// Catatan: Tidak ada oci_free_statement() di bagian paling akhir file.
// Semua resource dibebaskan di dalam blok logikanya masing-masing.
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Buat Campaign - Takmir</title>
    <link rel="stylesheet" href="../assets/css/crud-campaign.css"> 
    <style>
        /* CSS di atas dimasukkan di sini */
        <?php include '../assets/css/create-campaign.css'; ?>
    </style>
</head>

<body>
<div class="wrap">

    <div class="sidebar">
        <h3>Menu Admin</h3>
        <div class="side-list">
            <a href="dashboard_penerima.php">Dashboard</a>
            <a class="active" href="crud-campaign.php">Kelola Campaign</a>
            <a href="crud-donasi.php">Kelola Donasi</a>
            <a href="crud-donatur.php">Kelola Donatur</a>
            <a href="crud-laporan.php">Kelola Laporan</a>
            <a href="../index.php">Logout</a>
        </div>
    </div>

    <div class="content">

        <div class="page-head">
            <h1>Buat Campaign Baru</h1>
            <p>Tambahkan campaign donasi baru</p>
        </div>

        <div class="panel">

            <?php if ($message): ?>
            <div class="alert error">
                <?= esc($message) ?>
            </div>
            <?php endif; ?>

            <form method="post" action="" enctype="multipart/form-data">

                <div class="form-group">
                    <label class="required">Judul Campaign</label>
                    <input type="text" name="judul"
                         value="<?= esc($_POST['judul'] ?? '') ?>"
                         placeholder="Masukkan judul campaign"
                         required>
                </div>

                <div class="form-group">
                    <label class="required">Deskripsi</label>
                    <textarea name="deskripsi" 
                              placeholder="Jelaskan detail campaign dan tujuan penggalangan dana"
                              required><?= esc($_POST['deskripsi'] ?? '') ?></textarea>
                </div>

                <div class="form-row">
                    <div class="form-col">
                        <label class="required">Target Dana</label>
                        <input type="text" name="target"
                             value="<?= esc($_POST['target'] ?? '') ?>"
                             placeholder="Contoh: 5000000"
                             required>
                    </div>
                    <div class="form-col">
                        <label>Dana Terkumpul</label>
                        <input type="text" name="dana_terkumpul" id="dana_terkumpul"
                             value="<?= esc($_POST['dana_terkumpul'] ?? '0') ?>"
                             placeholder="Contoh: 1000000">
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-col">
                        <label class="required">Tanggal Mulai</label>
                        <input type="date" name="tanggal_mulai"
                             value="<?= esc($_POST['tanggal_mulai'] ?? date('Y-m-d')) ?>"
                             required>
                    </div>
                    <div class="form-col">
                        <label class="required">Tanggal Deadline</label>
                        <input type="date" name="tanggal_deadline"
                             value="<?= esc($_POST['tanggal_deadline'] ?? date('Y-m-d', strtotime('+30 days'))) ?>"
                             required>
                    </div>
                </div>

                <!-- Preview Section -->
                <div class="preview-container">
                    <h4>Preview Progress</h4>
                    <div id="preview_amount" class="preview-amount">Rp 0 terkumpul dari Rp 0</div>
                    <div class="progress-bar">
                        <div id="preview_bar" class="progress-fill">0%</div>
                    </div>
                </div>

                <div class="button-group">
                    <button class="btn" type="submit">Buat Campaign</button>
                    <a href="crud-campaign.php" class="btn secondary">Batal</a>
                </div>

            </form>

        </div>

    </div>
</div>

<footer>
  <p>© 2025 Takmir Masjid — Sistem Donasi</p>
</footer>

<script>
// JavaScript untuk preview progress - DIPERBAIKI
function parseNum(v){
    if(!v) return 0;
    return parseInt(String(v).replace(/[^0-9]/g, ''), 10) || 0;
}

function updatePreview(){
    var target = parseNum(document.querySelector('input[name="target"]').value);
    var dana = parseNum(document.getElementById('dana_terkumpul').value);
    var pct = (target>0)? Math.min(Math.max(Math.round((dana/target)*100),0),100) : 0;
    var previewBar = document.getElementById('preview_bar');
    var previewAmount = document.getElementById('preview_amount');
    
    var formatRupiah = new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        minimumFractionDigits: 0
    }).format;

    if(previewBar) {
        previewBar.style.width = pct + '%';
        previewBar.textContent = pct + '%';
        
        // Handle kasus 0% - hapus background color
        if (pct === 0) {
            previewBar.style.background = 'transparent';
            previewBar.style.color = 'transparent';
        } else {
            previewBar.style.background = 'linear-gradient(90deg, #4ecdc4, #1a535c)';
            previewBar.style.color = 'white';
        }
        
        // Handle progress sangat kecil (1-5%)
        if (pct > 0 && pct <= 5) {
            previewBar.style.minWidth = '40px';
        } else {
            previewBar.style.minWidth = '0px';
        }
    }
    
    if(previewAmount) {
        previewAmount.textContent = formatRupiah(dana) + ' terkumpul dari ' + formatRupiah(target);
    }
}

// Event listeners
document.querySelector('input[name="target"]').addEventListener('input', updatePreview);
document.getElementById('dana_terkumpul').addEventListener('input', updatePreview);

// Initialize preview
updatePreview();
</script>

</body>
</html>