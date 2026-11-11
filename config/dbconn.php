<?php
class Database
{
    private $host;
    private $port;
    private $database;
    private $username;
    private $password;

    public function __construct()
    {
        $config = require __DIR__ . '/config.php';
        $this->host     = $config['host'];
        $this->port     = $config['port'];
        $this->database = $config['dbname'];
        $this->username = $config['user'];
        $this->password = $config['pass'];
    }

    public function connect()
    {
        try {
            $pdo = new PDO(
                "mysql:host={$this->host};port={$this->port};dbname={$this->database};charset=utf8mb4",
                $this->username,
                $this->password
            );
            $pdo->setAttribute(
                PDO::ATTR_ERRMODE,
                PDO::ERRMODE_EXCEPTION
            );
            return $pdo;
        }
        catch(PDOException $e)
        {
            die("Database connection failed.");
        }
    }
}