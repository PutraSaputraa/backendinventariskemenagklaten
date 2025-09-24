<?php
include_once '../config/database.php';

$database = new Database();
$db = $database->getConnection();

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    // Get all statuses
    try {
        $query = "SELECT * FROM status_barang ORDER BY created_at ASC";
        $result = $db->query($query);

        $statuses = array();
        if ($result) {
            while ($row = $result->fetch_assoc()) {
                $statuses[] = array(
                    "id" => $row['id'],
                    "name" => $row['nama_status'],
                    "color" => $row['warna_class'],
                    "created_at" => $row['created_at']
                );
            }
            $result->free();
        }

        echo json_encode(array(
            "success" => true,
            "data" => $statuses
        ));

    } catch (Exception $e) {
        echo json_encode(array(
            "success" => false,
            "message" => $e->getMessage()
        ));
    }

} elseif ($method === 'POST') {
    // Add new status
    $input = json_decode(file_get_contents('php://input'), true);

    if (!$input || !isset($input['name'])) {
        echo json_encode(array(
            "success" => false,
            "message" => "Nama status tidak boleh kosong"
        ));
        exit;
    }

    try {
        $nama_status = $db->real_escape_string(trim($input['name']));
        $warna_class = isset($input['color']) ? $db->real_escape_string($input['color']) : 'bg-gray-100 text-gray-800';

        $query = "INSERT INTO status_barang (nama_status, warna_class) VALUES (?, ?)";
        $stmt = $db->prepare($query);
        $stmt->bind_param("ss", $nama_status, $warna_class);

        if ($stmt->execute()) {
            $insert_id = $stmt->insert_id;
            $stmt->close();

            echo json_encode(array(
                "success" => true,
                "message" => "Status berhasil ditambahkan",
                "data" => array(
                    "id" => $insert_id,
                    "name" => $nama_status,
                    "color" => $warna_class
                )
            ));
        } else {
            echo json_encode(array(
                "success" => false,
                "message" => "Gagal menambahkan status"
            ));
        }

    } catch (Exception $e) {
        if (strpos($e->getMessage(), 'Duplicate entry') !== false) {
            echo json_encode(array(
                "success" => false,
                "message" => "Status dengan nama tersebut sudah ada"
            ));
        } else {
            echo json_encode(array(
                "success" => false,
                "message" => $e->getMessage()
            ));
        }
    }

} elseif ($method === 'DELETE') {
    // Delete status
    $input = json_decode(file_get_contents('php://input'), true);

    if (!$input || !isset($input['id'])) {
        echo json_encode(array(
            "success" => false,
            "message" => "ID status tidak ditemukan"
        ));
        exit;
    }

    try {
        $id = intval($input['id']);

        // Begin transaction
        $db->begin_transaction();

        // Get status name that will be deleted
        $getStatusQuery = "SELECT nama_status FROM status_barang WHERE id = ?";
        $getStatusStmt = $db->prepare($getStatusQuery);
        $getStatusStmt->bind_param("i", $id);
        $getStatusStmt->execute();
        $statusResult = $getStatusStmt->get_result()->fetch_assoc();
        $getStatusStmt->close();

        if (!$statusResult) {
            $db->rollback();
            echo json_encode(array(
                "success" => false,
                "message" => "Status tidak ditemukan"
            ));
            exit;
        }

        $statusName = $statusResult['nama_status'];

        // Check if it's a protected status
        $protectedStatuses = ['Tersedia', 'Digunakan', 'Rusak'];
        if (in_array($statusName, $protectedStatuses)) {
            $db->rollback();
            echo json_encode(array(
                "success" => false,
                "message" => "Status ini tidak dapat dihapus karena merupakan status default sistem"
            ));
            exit;
        }

        // Update all items using this status to "Tersedia"
        $updateItemsQuery = "UPDATE barang SET status_barang = 'Tersedia' WHERE status_barang = ?";
        $updateItemsStmt = $db->prepare($updateItemsQuery);
        $updateItemsStmt->bind_param("s", $statusName);
        $updateItemsStmt->execute();
        $affectedRows = $updateItemsStmt->affected_rows;
        $updateItemsStmt->close();

        // Delete the status
        $deleteQuery = "DELETE FROM status_barang WHERE id = ?";
        $deleteStmt = $db->prepare($deleteQuery);
        $deleteStmt->bind_param("i", $id);

        if ($deleteStmt->execute()) {
            $db->commit();
            
            $message = "Status berhasil dihapus";
            if ($affectedRows > 0) {
                $message .= " dan {$affectedRows} barang telah diubah statusnya menjadi 'Tersedia'";
            }
            
            echo json_encode(array(
                "success" => true,
                "message" => $message,
                "affected_items" => $affectedRows
            ));
        } else {
            $db->rollback();
            echo json_encode(array(
                "success" => false,
                "message" => "Gagal menghapus status"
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
    
} else {
    echo json_encode(array(
        "success" => false,
        "message" => "Method tidak didukung"
    ));
}
?>
