<?php
declare(strict_types=1);
/** Parent class. Admin mewarisi identitas dan kontrak perilaku dari User. */
abstract class User {
    protected int $id;
    protected string $nama;
    protected string $username;
    public function __construct(int $id,string $nama,string $username) {
        $this->id=$id; $this->nama=$nama; $this->username=$username;
    }
    public function getId(): int { return $this->id; }
    public function getNama(): string { return $this->nama; }
    public function getUsername(): string { return $this->username; }
    abstract public function getDashboard(): string;
    abstract public function canModerate(): bool;
}
