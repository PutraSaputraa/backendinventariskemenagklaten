<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: http://localhost:3000');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

class Database {
    private $host = 'localhost';
    private $db_name = 'inventaris_kantor';
    private $username = 'root';
    private $password = '';
    public $conn;

    public function getConnection() {
        $this->conn = new mysqli(
            $this->host,
            $this->username,
            $this->password,
            $this->db_name
        );

        if ($this->conn->connect_error) {
            echo json_encode(array(
                "success" => false,
                "message" => "Koneksi gagal: " . $this->conn->connect_error
            ));
            exit();
        }

        // set charset ke UTF-8 supaya aman untuk karakter spesial
        $this->conn->set_charset("utf8");

        return $this->conn;
    }
}
?>
