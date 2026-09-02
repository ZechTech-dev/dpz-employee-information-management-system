<?php

class Database
{
    private $connection;

    public function __construct()
    {
        $this->connection = new mysqli(
            'localhost',
            'root',
            'Zech12345@',
            'servisis_db'
        );

        if ($this->connection->connect_error) {
            die("Database connection failed: " . $this->connection->connect_error);
        }
    }

    public function getConnection()
    {
        return $this->connection;
    }
}

$database = new Database();
$connected = $database->getConnection();
