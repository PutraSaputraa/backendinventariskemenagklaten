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
    $nama_barang   = isset($input['name']) ? $db->real_escape_string($input['name']) : null;
    $status_barang = isset($input['status']) ? $db->real_escape_string($input['status']) : null;
    $total_qty     = isset($input['totalQty']) ? intval($input['totalQty']) : null;
    $used_qty      = isset($input['usedQty']) ? intval($input['usedQty']) : null;

    // Ambil current values kalau total_qty/used_qty tidak diberikan
    if ($total_qty !== null || $used_qty !== null) {
        if ($total_qty === null || $used_qty === null) {
            $currentQuery = "SELECT total_qty, used_qty FROM barang WHERE id = ?";
            $currentStmt = $db->prepare($currentQuery);
            $currentStmt->bind_param("i", $id);
            $currentStmt->execute();
            $current = $currentStmt->get_result()->fetch_assoc();
            $currentStmt->close();

            if (!$current) {
                echo json_encode(array(
                    "success" => false,
                    "message" => "Barang tidak ditemukan"
                ));
                exit;
            }

            $total_qty = $total_qty ?? intval($current['total_qty']);
            $used_qty  = $used_qty ?? intval($current['used_qty']);
        }
        $available_qty = max($total_qty - $used_qty, 0);
    }

    // Bangun query dinamis
    $updateFields = [];
    $types = "";
    $values = [];

    if ($nama_barang !== null) {
        $updateFields[] = "nama_barang = ?";
        $types .= "s";
        $values[] = $nama_barang;
    }

    if ($status_barang !== null) {
        $updateFields[] = "status_barang = ?";
        $types .= "s";
        $values[] = $status_barang;
    }

    if ($total_qty !== null) {
        $updateFields[] = "total_qty = ?";
        $types .= "i";
        $values[] = $total_qty;
    }

    if ($used_qty !== null) {
        $updateFields[] = "used_qty = ?";
        $types .= "i";
        $values[] = $used_qty;
    }

    if (isset($available_qty)) {
        $updateFields[] = "available_qty = ?";
        $types .= "i";
        $values[] = $available_qty;
    }

    if (empty($updateFields)) {
        echo json_encode(array(
            "success" => false,
            "message" => "Tidak ada data yang diupdate"
        ));
        exit;
    }

    $query = "UPDATE barang SET " . implode(", ", $updateFields) . " WHERE id = ?";
    $types .= "i";
    $values[] = $id;

    $stmt = $db->prepare($query);
    $stmt->bind_param($types, ...$values);

    if ($stmt->execute()) {
        $stmt->close();

        // Ambil data terbaru
        $selectQuery = "SELECT * FROM barang WHERE id = ?";
        $selectStmt = $db->prepare($selectQuery);
        $selectStmt->bind_param("i", $id);
        $selectStmt->execute();
        $updatedItem = $selectStmt->get_result()->fetch_assoc();
        $selectStmt->close();

        echo json_encode(array(
            "success" => true,
            "message" => "Barang berhasil diupdate",
            "data" => array(
                "id" => $updatedItem['id'],
                "name" => $updatedItem['nama_barang'],
                "status" => $updatedItem['status_barang'],
                "totalQty" => intval($updatedItem['total_qty']),
                "availableQty" => intval($updatedItem['available_qty']),
                "usedQty" => intval($updatedItem['used_qty']),
                "lastUpdate" => date('Y-m-d', strtotime($updatedItem['updated_at']))
            )
        ));
    } else {
        echo json_encode(array(
            "success" => false,
            "message" => "Gagal mengupdate barang"
        ));
    }

} catch (Exception $e) {
    echo json_encode(array(
        "success" => false,
        "message" => $e->getMessage()
    ));
}
?>
