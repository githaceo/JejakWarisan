<?php
declare(strict_types=1);
final class StoryRepository {
 public function __construct(private PDO $connection) {}
 public function allApproved(): array { return $this->connection->query("SELECT * FROM cerita WHERE status='approved' ORDER BY id DESC")->fetchAll(); }
 public function findApproved(int $id): ?array { $q=$this->connection->prepare("SELECT * FROM cerita WHERE id=? AND status='approved'");$q->execute([$id]);return $q->fetch()?:null; }
 public function save(array $d,?int $id=null): void {
  if($id){$q=$this->connection->prepare('UPDATE cerita SET judul=?,isi=?,kategori=?,daerah=?,alamat=?,latitude=?,longitude=?,foto=?,sumber=? WHERE id=?');$q->execute([$d['judul'],$d['isi'],$d['kategori'],$d['daerah'],$d['alamat'],$d['latitude'],$d['longitude'],$d['foto'],$d['sumber'],$id]);}
  else{$q=$this->connection->prepare("INSERT INTO cerita(judul,isi,kategori,daerah,alamat,latitude,longitude,foto,sumber,status) VALUES(?,?,?,?,?,?,?,?,?,'approved')");$q->execute([$d['judul'],$d['isi'],$d['kategori'],$d['daerah'],$d['alamat'],$d['latitude'],$d['longitude'],$d['foto'],$d['sumber']]);}
 }
 public function delete(int $id): void {$q=$this->connection->prepare('DELETE FROM cerita WHERE id=?');$q->execute([$id]);}
 public function recommend(?string $category=null): ?array { if($category){$q=$this->connection->prepare("SELECT * FROM cerita WHERE status='approved' AND kategori=? ORDER BY RAND() LIMIT 1");$q->execute([$category]);}else{$q=$this->connection->query("SELECT * FROM cerita WHERE status='approved' ORDER BY RAND() LIMIT 1");}return $q->fetch()?:null; }
}
