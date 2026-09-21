<?php

class Database
{
    private $connected;

    public function __construct()
    {
        $this->connected = new mysqli(
            'localhost',
            'root',
            'Zech12345@',
            'servisis_db'
        );

        if ($this->connected->connect_error) {
            die("Database connection failed: " . $this->connected->connect_error);
        }
    }

    public function getConnection()
    {
        return $this->connected;
    }
}

$database = new Database();
$connected = $database->getConnection();
