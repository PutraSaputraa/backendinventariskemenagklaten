<?php
include_once '../config/database.php';

$database = new Database();
$db = $database->getConnection();

$barang_id = isset($_GET['barang_id']) ? intval($_GET['barang_id']) : null;

if (!$barang_id) {
    echo json_encode(array(
        "success" => false,
        "message" => "ID barang tidak ditemukan"
    ));
    exit;
}

try {
    $query = "SELECT p.*, b.nama_barang 
              FROM peminjaman p 
              JOIN barang b ON p.barang_id = b.id 
              WHERE p.barang_id = ? AND p.status_pinjam = 'dipinjam'
              ORDER BY p.tanggal_pinjam DESC";

    $stmt = $db->prepare($query);
    $stmt->bind_param("i", $barang_id);
    $stmt->execute();
    $result = $stmt->get_result();

    $borrowers = array();
    while ($row = $result->fetch_assoc()) {
        $borrowers[] = array(
            "id" => $row['id'],
            "nama_peminjam" => $row['nama_peminjam'],
            "surat_pinjam" => $row['surat_pinjam'],
            "jumlah_pinjam" => intval($row['jumlah_pinjam']),
            "tanggal_pinjam" => $row['tanggal_pinjam'],
            "nama_barang" => $row['nama_barang']
        );
    }
    $stmt->close();

    echo json_encode(array(
        "success" => true,
        "data" => $borrowers,
        "count" => count($borrowers)
    ));

} catch (Exception $e) {
    echo json_encode(array(
        "success" => false,
        "message" => $e->getMessage()
    ));
}
?>
