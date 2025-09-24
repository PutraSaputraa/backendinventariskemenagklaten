<?php
include_once '../config/database.php';

$database = new Database();
$db = $database->getConnection();

$input = json_decode(file_get_contents('php://input'), true);

if (!$input || !isset($input['peminjaman_id'])) {
    echo json_encode(array(
        "success" => false,
        "message" => "ID peminjaman tidak ditemukan"
    ));
    exit;
}

try {
    $peminjaman_id = intval($input['peminjaman_id']);

    // Mulai transaction
    $db->begin_transaction();

    // Get peminjaman data
    $getPeminjamanQuery = "SELECT * FROM peminjaman WHERE id = ? AND status_pinjam = 'dipinjam'";
    $getPeminjamanStmt = $db->prepare($getPeminjamanQuery);
    $getPeminjamanStmt->bind_param("i", $peminjaman_id);
    $getPeminjamanStmt->execute();
    $peminjamanResult = $getPeminjamanStmt->get_result();
    $peminjaman = $peminjamanResult->fetch_assoc();
    $getPeminjamanStmt->close();

    if (!$peminjaman) {
        $db->rollback();
        echo json_encode(array(
            "success" => false,
            "message" => "Data peminjaman tidak ditemukan atau sudah dikembalikan"
        ));
        exit;
    }

    // Update status peminjaman menjadi 'dikembalikan'
    $updatePeminjamanQuery = "UPDATE peminjaman SET 
                              status_pinjam = 'dikembalikan', 
                              tanggal_kembali = NOW() 
                              WHERE id = ?";
    $updatePeminjamanStmt = $db->prepare($updatePeminjamanQuery);
    $updatePeminjamanStmt->bind_param("i", $peminjaman_id);
    
    if (!$updatePeminjamanStmt->execute()) {
        $db->rollback();
        echo json_encode(array(
            "success" => false,
            "message" => "Gagal mengupdate status peminjaman"
        ));
        exit;
    }
    $updatePeminjamanStmt->close();

    // Update jumlah barang (kembalikan ke available)
    $barang_id = $peminjaman['barang_id'];
    $jumlah_kembali = $peminjaman['jumlah_pinjam'];

    $updateBarangQuery = "UPDATE barang SET 
                         used_qty = used_qty - ?, 
                         available_qty = available_qty + ? 
                         WHERE id = ?";
    $updateBarangStmt = $db->prepare($updateBarangQuery);
    $updateBarangStmt->bind_param("iii", $jumlah_kembali, $jumlah_kembali, $barang_id);
    
    if (!$updateBarangStmt->execute()) {
        $db->rollback();
        echo json_encode(array(
            "success" => false,
            "message" => "Gagal mengupdate jumlah barang"
        ));
        exit;
    }
    $updateBarangStmt->close();

    // Commit transaction
    $db->commit();

    echo json_encode(array(
        "success" => true,
        "message" => "Barang berhasil dikembalikan",
        "data" => array(
            "peminjaman_id" => $peminjaman_id,
            "nama_peminjam" => $peminjaman['nama_peminjam'],
            "jumlah_dikembalikan" => $jumlah_kembali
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