<?php
declare(strict_types=1);
/** Inheritance: Admin adalah turunan User. */
final class Admin extends User {
    public function getDashboard(): string { return '?page=manage'; }
    public function canModerate(): bool { return true; }
}
