<?php
include_once '../config/database.php';

$database = new Database();
$db = $database->getConnection();

$input = json_decode(file_get_contents('php://input'), true);

if (!$input || !isset($input['id'])) {
    echo json_encode(array(
        "success" => false,
        "message" => "ID barang tidak ditemukan"
    ));
    exit;
}

try {
    $id = intval($input['id']);

    // Mulai transaction
    $db->begin_transaction();

    // Cek apakah barang masih dipinjam
    $checkQuery = "SELECT COUNT(*) as count FROM peminjaman WHERE barang_id = ? AND status_pinjam = 'dipinjam'";
    $checkStmt = $db->prepare($checkQuery);
    $checkStmt->bind_param("i", $id);
    $checkStmt->execute();
    $result = $checkStmt->get_result()->fetch_assoc();
    $checkStmt->close();

    if ($result['count'] > 0) {
        $db->rollback();
        echo json_encode(array(
            "success" => false,
            "message" => "Barang tidak dapat dihapus karena masih ada yang meminjam"
        ));
        exit;
    }

    // Hapus riwayat peminjaman yang sudah dikembalikan
    $deleteHistoryQuery = "DELETE FROM peminjaman WHERE barang_id = ?";
    $deleteHistoryStmt = $db->prepare($deleteHistoryQuery);
    $deleteHistoryStmt->bind_param("i", $id);
    $deleteHistoryStmt->execute();
    $deleteHistoryStmt->close();

    // Hapus barang
    $deleteQuery = "DELETE FROM barang WHERE id = ?";
    $deleteStmt = $db->prepare($deleteQuery);
    $deleteStmt->bind_param("i", $id);

    if ($deleteStmt->execute()) {
        $db->commit();
        echo json_encode(array(
            "success" => true,
            "message" => "Barang berhasil dihapus"
        ));
    } else {
        $db->rollback();
        echo json_encode(array(
            "success" => false,
            "message" => "Gagal menghapus barang"
        ));
    }
    $deleteStmt->close();

} catch (Exception $e) {
    $db->rollback();
    echo json_encode(array(
        "success" => false,
        "message" => $e->getMessage()
    ));
}
?>