<?php
declare(strict_types=1);
/** Factory hanya membentuk objek Admin; pengunjung publik tidak membutuhkan akun. */
final class UserFactory {
    public static function fromArray(array $data): User {
        if (($data['peran'] ?? '') !== 'admin') {
            throw new InvalidArgumentException('Peran pengguna tidak dikenal.');
        }
        return new Admin((int)($data['id']??0),(string)($data['nama']??''),(string)($data['username']??''));
    }
}
