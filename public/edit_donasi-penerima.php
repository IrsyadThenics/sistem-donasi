<?php
session_start();
require_once '../config/db.php';

// ------------------------------
// CEK LOGIN
// ------------------------------
if (!isset($_SESSION['username'])) {
    header("Location: ../auth/login_penerima.php");
    exit;
}

$username = $_SESSION['username'];

// ------------------------------
// AMBIL ID PENERIMA
// ------------------------------
$stmt = oci_parse($conn, "
    SELECT id_penerima 
    FROM penerima 
    WHERE username = :usr
");
oci_bind_by_name($stmt, ":usr", $username);
oci_execute($stmt);

$row = oci_fetch_assoc($stmt);
oci_free_statement($stmt);

if (!$row) {
    header("Location: ../auth/login_penerima.php");
    exit;
}

$id_penerima = $row['ID_PENERIMA'];

// ------------------------------
// AMBIL ID DONASI
// ------------------------------
$id_donasi = $_GET['id'] ?? $_GET['id_donasi'] ?? null;
if (!$id_donasi) {
    header("Location: crud-donasi.php");
    exit;
}

// ------------------------------
// AMBIL DATA DONASI
// ------------------------------
$sql = "
    SELECT d.*, c.judul_campaign 
    FROM donasi d
    JOIN campaign c ON d.id_campaign = c.id_campaign
    WHERE d.id_donasi = :id
";
$stmt = oci_parse($conn, $sql);
oci_bind_by_name($stmt, ":id", $id_donasi);
oci_execute($stmt);

$data = oci_fetch_assoc($stmt);
oci_free_statement($stmt);

if (!$data) {
    $_SESSION['message'] = "Data donasi tidak ditemukan!";
    $_SESSION['message_class'] = "error";
    header("Location: crud-donasi.php");
    exit;
}

$jumlah_lama = floatval($data['JUMLAH_DONASI']);

$message = "";
$message_class = "";

// ------------------------------
// PROSES UPDATE
// ------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $jumlah_baru = floatval(str_replace(['.', ','], '', $_POST['jumlah'] ?? 0));
    $metode      = trim($_POST['metode'] ?? '');
    $pesan       = trim($_POST['pesan'] ?? '');

    if ($jumlah_baru <= 0) {
        $message = "Jumlah tidak valid!";
        $message_class = "error";
    } else {

        $selisih = $jumlah_baru - $jumlah_lama;

        // Update donasi
        $stmt_up = oci_parse($conn, "
            UPDATE donasi 
            SET jumlah_donasi = :jml, metode = :met, pesan = :pes
            WHERE id_donasi = :id
        ");
        oci_bind_by_name($stmt_up, ":jml", $jumlah_baru);
        oci_bind_by_name($stmt_up, ":met", $metode);
        oci_bind_by_name($stmt_up, ":pes", $pesan);
        oci_bind_by_name($stmt_up, ":id", $id_donasi);

        if (!oci_execute($stmt_up, OCI_NO_AUTO_COMMIT)) {
            $message = "Gagal memperbarui donasi!";
            $message_class = "error";
            oci_rollback($conn);
        } else {

            if ($selisih != 0) {
                $stmt_cam = oci_parse($conn, "
                    UPDATE campaign 
                    SET dana_terkumpul = NVL(dana_terkumpul,0) + :s
                    WHERE id_campaign = :cid
                ");
                oci_bind_by_name($stmt_cam, ":s", $selisih);
                oci_bind_by_name($stmt_cam, ":cid", $data['ID_CAMPAIGN']);

                if (!oci_execute($stmt_cam, OCI_NO_AUTO_COMMIT)) {
                    $message = "Gagal mengubah total dana campaign!";
                    $message_class = "error";
                    oci_rollback($conn);
                }
            }

            if (oci_commit($conn)) {
                $_SESSION['message']       = "Donasi berhasil diperbarui!";
                $_SESSION['message_class'] = "success";
                header("Location: crud-donasi.php");
                exit;
            }
        }
    }
}

// ------------------------------
// NILAI FORM
// ------------------------------
$current_jumlah = $_POST['jumlah'] ?? $data['JUMLAH_DONASI'];
$current_metode = $_POST['metode'] ?? $data['METODE'];
$current_pesan  = $_POST['pesan']  ?? $data['PESAN'];

?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Edit Donasi</title>
    <link rel="stylesheet" href="../assets/css/index.css">

    <style>
body {
    background: linear-gradient(120deg, #f5f7fa 0%, #c3cfe2 100%);
    min-height: 100vh;
    margin: 0;
    font-family: 'Segoe UI', Arial, sans-serif;
}
.form-card {
    width: 90%;
    max-width: 560px;
    margin: 50px auto;
    background: white;
    padding: 2rem 2.5rem;
    border-radius: 16px;
    box-shadow: 0 10px 30px rgba(0,0,0,0.09);
}
.form-card h2 {
    margin-bottom: 0.5rem;
}
.form-card label {
    display: block;
    margin: 1rem 0 0.35rem;
    font-weight: 500;
}
.form-card input,
.form-card select,
.form-card textarea {
    width: 100%;
    padding: 0.5rem 0.7rem;
    margin-bottom: 0.5rem;
    border: 1px solid #d2d2d2;
    border-radius: 6px;
    font-size: 1rem;
    box-sizing: border-box;
}
.btn-group {
    display: flex;
    gap: 10px;
    margin-top: 1.5rem;
}

.btn {
    flex: 1;
    padding: 0.8rem 1rem;
    border-radius: 8px;
    font-weight: bold;
    text-align: center;
    font-size: 1rem;
    cursor: pointer;
    border: none;
    transition: 0.2s;
}

.btn-save {
    background: linear-gradient(135deg, #4ecdc4 0%, #1a535c 100%);
    color: white;
}
.btn-save:hover {
    background: linear-gradient(135deg, #1a535c 0%, #4ecdc4 100%);
}
.btn-back {
    background-color: #d8e3e7;
    color: #222;
}
.btn-back:hover {
    background-color: #b0bec5;
}

/* Pesan sukses/error */
.message {
    margin-bottom: 1rem;
    padding: 0.6rem 1rem;
    border-radius: 6px;
    font-weight: 500;
}
.message.success {
    background: #e0ffe0;
    color: #278c27;
}
.message.error {
    background: #ffe0e0;
    color: #c0392b;
}

/* Responsive */
@media (max-width: 500px) {
    .form-card {
        padding: 1rem;
        max-width: 98vw;
    }
}
</style>


</head>
<body>

<div class="form-card">
    <h2>Edit Donasi</h2>
    <p><strong>Campaign:</strong> <?= htmlspecialchars($data['JUDUL_CAMPAIGN']) ?></p>
    <?php if ($message): ?>
        <div class="message <?= $message_class ?>">
            <?= htmlspecialchars($message) ?>
        </div>
    <?php endif; ?>
    <form method="POST">
        <label>Jumlah Donasi</label>
        <input type="text" name="jumlah" value="<?= htmlspecialchars($current_jumlah) ?>" required>
        <label>Metode Pembayaran</label>
        <select name="metode">
            <option value="Transfer Bank" <?= $current_metode == 'Transfer Bank' ? 'selected' : '' ?>>Transfer Bank</option>
            <option value="E-Wallet" <?= $current_metode == 'E-Wallet' ? 'selected' : '' ?>>E-Wallet</option>
            <option value="Tunai" <?= $current_metode == 'Tunai' ? 'selected' : '' ?>>Tunai</option>
        </select>
        <label>Pesan (opsional)</label>
        <textarea name="pesan" rows="4"><?= htmlspecialchars($current_pesan) ?></textarea>
        <div class="btn-group">
            <button type="submit" class="btn btn-save">Simpan</button>
            <a href="crud-donasi.php" class="btn btn-back">Batal</a>
        </div>
    </form>
</div>


</body>
</html>

<?php oci_close($conn); ?>
