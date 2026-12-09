<?php
declare(strict_types=1);
session_start();
require_once __DIR__.'/app/Database/Database.php';
require_once __DIR__.'/app/Models/User.php';
require_once __DIR__.'/app/Models/Admin.php';
require_once __DIR__.'/app/Models/UserFactory.php';
require_once __DIR__.'/app/Repositories/StoryRepository.php';

// Tetap memakai database lama agar arsip cerita tidak perlu dipindahkan.
const DB_HOST = '127.0.0.1';
const DB_NAME = 'jejak_warisan_php';
const DB_USER = 'root';
const DB_PASS = '';
function db(): PDO { return Database::getInstance(DB_HOST, DB_NAME, DB_USER, DB_PASS)->getConnection(); }
function current_user(): ?User { $data=$_SESSION['user']??null; return $data?UserFactory::fromArray($data):null; }
function story_repository(): StoryRepository { return new StoryRepository(db()); }
function e(?string $v): string { return htmlspecialchars($v??'',ENT_QUOTES,'UTF-8'); }
function user(): ?array { return $_SESSION['user']??null; }
function is_admin(): bool { return current_user()?->canModerate()??false; }
function require_admin(): void { if(!is_admin()){http_response_code(403);flash('error','Akses khusus admin.');redirect('?page=home');} }
function redirect(string $to): never { header('Location: '.$to); exit; }
function flash(string $type,string $message): void { $_SESSION['flash']=['type'=>$type,'message'=>$message]; }
function csrf_field(): string { if(empty($_SESSION['csrf']))$_SESSION['csrf']=bin2hex(random_bytes(32));return '<input type="hidden" name="csrf" value="'.e($_SESSION['csrf']).'">'; }
function verify_csrf(): void { if($_SERVER['REQUEST_METHOD']==='POST'&&!hash_equals($_SESSION['csrf']??'',$_POST['csrf']??'')){http_response_code(419);exit('Sesi formulir tidak valid. Muat ulang halaman.');} }
function make_password(string $plain): string { return password_hash($plain,PASSWORD_DEFAULT); }
function password_matches_legacy(string $plain,string $stored): bool {
 if(str_starts_with($stored,'pbkdf2$')) { $p=explode('$',$stored); if(count($p)!==4)return false; $salt=base64_decode($p[2],true);$expected=base64_decode($p[3],true);if($salt===false||$expected===false)return false;$actual=hash_pbkdf2('sha256',$plain,$salt,(int)$p[1],32,true);return hash_equals($expected,$actual); }
 return password_verify($plain,$stored)||hash_equals($stored,$plain);
}
function setup_database(): void {
 $pdo=db();
 // CREATE TABLE hanya membuat tabel yang belum ada; tabel lama tidak dihapus/dikosongkan.
 $pdo->exec("CREATE TABLE IF NOT EXISTS pengguna (id INT AUTO_INCREMENT PRIMARY KEY,nama VARCHAR(100) NOT NULL,username VARCHAR(50) UNIQUE NOT NULL,password VARCHAR(255) NOT NULL,peran VARCHAR(20) NOT NULL DEFAULT 'kontributor') ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
 $pdo->exec("CREATE TABLE IF NOT EXISTS cerita (id INT AUTO_INCREMENT PRIMARY KEY,judul VARCHAR(150) NOT NULL,isi TEXT NOT NULL,kategori VARCHAR(30) NOT NULL,daerah VARCHAR(80),sumber VARCHAR(200),status VARCHAR(20) DEFAULT 'pending',id_pengirim INT NULL,created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
 $cols=$pdo->query('SHOW COLUMNS FROM cerita')->fetchAll(PDO::FETCH_COLUMN);
 $add=['alamat'=>"ALTER TABLE cerita ADD alamat VARCHAR(255) NULL",'latitude'=>"ALTER TABLE cerita ADD latitude DECIMAL(10,7) NULL",'longitude'=>"ALTER TABLE cerita ADD longitude DECIMAL(10,7) NULL",'foto'=>"ALTER TABLE cerita ADD foto VARCHAR(500) NULL"];
 foreach($add as $name=>$sql) if(!in_array($name,$cols,true))$pdo->exec($sql);
 $q=$pdo->prepare('SELECT id FROM pengguna WHERE username=?');$q->execute(['admin']);
 if(!$q->fetch()){$q=$pdo->prepare("INSERT INTO pengguna(nama,username,password,peran) VALUES(?,?,?,'admin')");$q->execute(['Administrator','admin',make_password('admin123')]);}
}
