<?php
include_once '../config/database.php'; // ini berisi class Database dengan mysqli

$database = new Database();
$db = $database->getConnection();

$input = json_decode(file_get_contents('php://input'), true);

if (
    !$input ||
    !isset($input['barang_id']) ||
    !isset($input['nama_peminjam']) ||
    !isset($input['surat_pinjam'])
) {
    echo json_encode(array(
        "success" => false,
        "message" => "Data tidak lengkap"
    ));
    exit;
}

$barang_id = intval($input['barang_id']);
$nama_peminjam = $db->real_escape_string(trim($input['nama_peminjam']));
$surat_pinjam = $db->real_escape_string(trim($input['surat_pinjam']));
$jumlah_pinjam = intval($input['jumlah_pinjam'] ?? 1);
$tanggal_pinjam = $db->real_escape_string($input['tanggal_pinjam'] ?? date('Y-m-d'));

try {
    // Mulai transaction
    $db->begin_transaction();

    // Cek barang
    $checkQuery = "SELECT * FROM barang WHERE id = ?";
    $checkStmt = $db->prepare($checkQuery);
    $checkStmt->bind_param("i", $barang_id);
    $checkStmt->execute();
    $result = $checkStmt->get_result();
    $item = $result->fetch_assoc();
    $checkStmt->close();

    if (!$item) {
        $db->rollback();
        echo json_encode(array("success" => false, "message" => "Barang tidak ditemukan"));
        exit;
    }

    if ($item['available_qty'] < $jumlah_pinjam) {
        $db->rollback();
        echo json_encode(array("success" => false, "message" => "Jumlah barang tersedia tidak mencukupi"));
        exit;
    }

    // Insert peminjaman
    $borrowQuery = "INSERT INTO peminjaman (barang_id, nama_peminjam, surat_pinjam, jumlah_pinjam, tanggal_pinjam) 
                    VALUES (?, ?, ?, ?, ?)";
    $borrowStmt = $db->prepare($borrowQuery);
    $borrowStmt->bind_param("issis", $barang_id, $nama_peminjam, $surat_pinjam, $jumlah_pinjam, $tanggal_pinjam);
    if (!$borrowStmt->execute()) {
        $db->rollback();
        echo json_encode(array("success" => false, "message" => "Gagal menyimpan data peminjaman"));
        exit;
    }
    $peminjaman_id = $borrowStmt->insert_id;
    $borrowStmt->close();

    // Update barang
    $new_used_qty = $item['used_qty'] + $jumlah_pinjam;
    $new_available_qty = $item['available_qty'] - $jumlah_pinjam;

    $updateQuery = "UPDATE barang SET used_qty = ?, available_qty = ? WHERE id = ?";
    $updateStmt = $db->prepare($updateQuery);
    $updateStmt->bind_param("iii", $new_used_qty, $new_available_qty, $barang_id);
    if (!$updateStmt->execute()) {
        $db->rollback();
        echo json_encode(array("success" => false, "message" => "Gagal mengupdate jumlah barang"));
        exit;
    }
    $updateStmt->close();

    // Commit
    $db->commit();

    echo json_encode(array(
        "success" => true,
        "message" => "Barang berhasil dipinjam",
        "data" => array(
            "peminjaman_id" => $peminjaman_id,
            "barang_id" => $barang_id,
            "nama_peminjam" => $nama_peminjam,
            "surat_pinjam" => $surat_pinjam,
            "jumlah_pinjam" => $jumlah_pinjam,
            "tanggal_pinjam" => $tanggal_pinjam
        )
    ));

} catch (Exception $e) {
    $db->rollback();
    echo json_encode(array(
        "success" => false,
        "message" => $e->getMessage()
    ));
}
?>
