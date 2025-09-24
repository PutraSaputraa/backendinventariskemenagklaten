<?php
include_once '../config/database.php';

$database = new Database();
$db = $database->getConnection();

$input = json_decode(file_get_contents('php://input'), true);

if (!$input || !isset($input['name']) || !isset($input['totalQty'])) {
    echo json_encode(array(
        "success" => false,
        "message" => "Data tidak lengkap"
    ));
    exit;
}

try {
    $nama_barang   = $db->real_escape_string($input['name']);
    $status_barang = isset($input['status']) ? $db->real_escape_string($input['status']) : 'Tersedia';
    $total_qty     = intval($input['totalQty']);
    $used_qty      = intval($input['usedQty'] ?? 0);
    $available_qty = $total_qty - $used_qty;

    $query = "INSERT INTO barang (nama_barang, status_barang, total_qty, available_qty, used_qty) 
              VALUES (?, ?, ?, ?, ?)";

    $stmt = $db->prepare($query);
    $stmt->bind_param("ssiii", $nama_barang, $status_barang, $total_qty, $available_qty, $used_qty);

    if ($stmt->execute()) {
        $insert_id = $stmt->insert_id;
        $stmt->close();

        echo json_encode(array(
            "success" => true,
            "message" => "Barang berhasil ditambahkan",
            "id" => $insert_id
        ));
    } else {
        echo json_encode(array(
            "success" => false,
            "message" => "Gagal menambahkan barang"
        ));
    }

} catch (Exception $e) {
    echo json_encode(array(
        "success" => false,
        "message" => $e->getMessage()
    ));
}
?>
