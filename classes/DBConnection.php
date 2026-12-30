<?php
require_once __DIR__ . '/../includes/D1Client.php';

class DBConnection
{
    public ?D1Client $conn = null;

    public function __construct()
    {
        if (!isset($this->conn)) {
            $this->conn = new D1Client();
        }
    }

    public function __destruct()
    {
        if ($this->conn !== null) {
            $this->conn->close();
        }
    }
}
