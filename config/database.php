<?php
// Database Configuration
class Database {
    private $host = "localhost";
    private $db_name = "petzen";
    private $username = "root";
    private $password = "";
    public $conn;

    public function getConnection() {
        $this->conn = null;
        try {
            $this->conn = new PDO("mysql:host=" . $this->host . ";dbname=" . $this->db_name, $this->username, $this->password);
            $this->conn->exec("set names utf8");
            $this->conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        } catch(PDOException $exception) {
            echo "Connection error: " . $exception->getMessage();
        }
        return $this->conn;
    }
}

// Application Configuration
define('APP_NAME', 'PetZen');
define('APP_URL', 'http://localhost/PetZen/');
define('UPLOAD_PATH', 'uploads/');
define('EMAIL_FROM', 'noreply@petzen.com');

// Session Configuration
ini_set('session.cookie_httponly', 1);
ini_set('session.use_only_cookies', 1);
ini_set('session.cookie_secure', 0); // Set to 1 when using HTTPS
session_start();
?>
