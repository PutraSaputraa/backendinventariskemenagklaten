<?php
include_once '../config/database.php';

$database = new Database();
$db = $database->getConnection();

try {
    $query = "SELECT * FROM barang ORDER BY created_at DESC";
    $result = $db->query($query);

    $barang = array();
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $barang[] = array(
                "id" => $row['id'],
                "name" => $row['nama_barang'],
                "status" => $row['status_barang'],
                "totalQty" => intval($row['total_qty']),
                "availableQty" => intval($row['available_qty']),
                "usedQty" => intval($row['used_qty']),
                "lastUpdate" => date('Y-m-d', strtotime($row['updated_at']))
            );
        }
        $result->free();
    }

    echo json_encode(array(
        "success" => true,
        "data" => $barang
    ));

} catch (Exception $e) {
    echo json_encode(array(
        "success" => false,
        "message" => $e->getMessage()
    ));
}
?>
