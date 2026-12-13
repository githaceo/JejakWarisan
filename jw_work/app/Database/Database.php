<?php
declare(strict_types=1);
/** Encapsulation + Singleton: koneksi PDO disimpan secara private. */
final class Database {
    private static ?self $instance = null;
    private PDO $connection;
    private function __construct(string $host,string $database,string $username,string $password) {
        $this->connection = new PDO("mysql:host={$host};dbname={$database};charset=utf8mb4",$username,$password,[
            PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES=>false
        ]);
    }
    public static function getInstance(string $host,string $database,string $username,string $password): self {
        if(self::$instance===null) self::$instance=new self($host,$database,$username,$password);
        return self::$instance;
    }
    public function getConnection(): PDO { return $this->connection; }
}
