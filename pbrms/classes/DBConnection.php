<?php
if(!defined('DB_SERVER')){
    require_once(__DIR__ . "/../initialize.php");
}
require_once(__DIR__ . "/D1Client.php");

class DBConnection{

    private $host = DB_SERVER;
    private $username = DB_USERNAME;
    private $password = DB_PASSWORD;
    private $database = DB_NAME;
    
    public $conn;
    
    public function __construct(){
        if (!isset($this->conn)) {
            if (defined('DB_DRIVER') && DB_DRIVER === 'd1') {
                $this->conn = new D1Connection(CF_ACCOUNT_ID, CF_D1_DATABASE_ID, CF_API_TOKEN);
            } else {
                $this->conn = new mysqli($this->host, $this->username, $this->password, $this->database);
                if (!$this->conn) {
                    echo 'Cannot connect to database server';
                    exit;
                }
            }
        }
    }

    public function __destruct(){
        if ($this->conn) {
            $this->conn->close();
        }
    }
}
?>
