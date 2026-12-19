<?php
declare(strict_types=1);
session_start();
const DB_HOST='localhost';
const DB_NAME='somali_national_university';
const DB_USER='root';
const DB_PASS='';
try {
  $pdo = new PDO('mysql:host='.DB_HOST.';dbname='.DB_NAME.';charset=utf8mb4', DB_USER, DB_PASS, [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES => false
  ]);
} catch (PDOException $e) {
  http_response_code(500);
  exit('Database connection error. Check config.php and import database.sql.');
}
function e($value): string { return htmlspecialchars((string)$value, ENT_QUOTES|ENT_SUBSTITUTE, 'UTF-8'); }
function csrf_token(): string { if (empty($_SESSION['csrf'])) $_SESSION['csrf']=bin2hex(random_bytes(32)); return $_SESSION['csrf']; }
function csrf_check(): void { if (!hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) { http_response_code(419); exit('Invalid CSRF token. Refresh and try again.'); } }
function logged_in(): bool { return isset($_SESSION['user']); }
function is_student(): bool { return ($_SESSION['user']['role'] ?? '') === 'student'; }
function is_lecturer(): bool { return ($_SESSION['user']['role'] ?? '') === 'lecturer' && !empty($_SESSION['user']['lecturer_id']); }
function portal_home(): string {
  if (is_student()) return 'student_portal.php';
  if (is_lecturer()) return 'lecturer_portal.php';
  return 'index.php';
}
function require_login(): void {
  if (!logged_in()) { header('Location: login.php'); exit; }
  if (is_student() || is_lecturer()) { header('Location: ' . portal_home()); exit; }
}
function require_student_login(): void {
  if (!logged_in()) { header('Location: login.php'); exit; }
  if (!is_student()) { header('Location: ' . portal_home()); exit; }
}
function require_lecturer_login(): void {
  if (!logged_in()) { header('Location: login.php'); exit; }
  if (!is_lecturer()) { header('Location: ' . portal_home()); exit; }
}
const DEFAULT_PORTAL_PASSWORD = '12345678';
const DEFAULT_STUDENT_PASSWORD = DEFAULT_PORTAL_PASSWORD;
function ensure_portal_auth_schema(PDO $pdo, string $table, string $logTable, string $fkCol): void {
  $cols = $pdo->query("SHOW COLUMNS FROM `{$table}`")->fetchAll(PDO::FETCH_COLUMN);
  if (!in_array('password_hash', $cols, true)) {
    $pdo->exec("ALTER TABLE `{$table}` ADD COLUMN password_hash VARCHAR(255) NULL AFTER status");
  }
  if (!in_array('must_change_password', $cols, true)) {
    $pdo->exec("ALTER TABLE `{$table}` ADD COLUMN must_change_password TINYINT(1) NOT NULL DEFAULT 1 AFTER password_hash");
  }
  if (!in_array('password_changed_at', $cols, true)) {
    $pdo->exec("ALTER TABLE `{$table}` ADD COLUMN password_changed_at DATETIME NULL AFTER must_change_password");
  }
  if (!in_array('last_login_at', $cols, true)) {
    $pdo->exec("ALTER TABLE `{$table}` ADD COLUMN last_login_at DATETIME NULL AFTER password_changed_at");
  }
  $pdo->exec("
    CREATE TABLE IF NOT EXISTS `{$logTable}` (
      id INT AUTO_INCREMENT PRIMARY KEY,
      `{$fkCol}` INT NOT NULL,
      action VARCHAR(60) NOT NULL,
      details VARCHAR(255) NULL,
      ip_address VARCHAR(45) NULL,
      created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
      CONSTRAINT `fk_{$logTable}_ref` FOREIGN KEY (`{$fkCol}`) REFERENCES `{$table}`(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  ");
  $missing = $pdo->query("SELECT id FROM `{$table}` WHERE password_hash IS NULL OR password_hash = ''")->fetchAll();
  if ($missing) {
    $defaultHash = password_hash(DEFAULT_PORTAL_PASSWORD, PASSWORD_DEFAULT);
    $upd = $pdo->prepare("UPDATE `{$table}` SET password_hash = ?, must_change_password = 1 WHERE id = ?");
    foreach ($missing as $row) {
      $upd->execute([$defaultHash, (int)$row['id']]);
    }
  }
}
function ensure_student_auth_schema(PDO $pdo): void {
  ensure_portal_auth_schema($pdo, 'students', 'student_activity_logs', 'student_id');
}
function ensure_lecturer_auth_schema(PDO $pdo): void {
  ensure_portal_auth_schema($pdo, 'lecturers', 'lecturer_activity_logs', 'lecturer_id');
}
function log_portal_activity(PDO $pdo, string $logTable, string $fkCol, int $entityId, string $action, string $details = ''): void {
  $ip = substr((string)($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45) ?: null;
  $stmt = $pdo->prepare("INSERT INTO `{$logTable}`(`{$fkCol}`, action, details, ip_address) VALUES(?, ?, ?, ?)");
  $stmt->execute([$entityId, $action, $details ?: null, $ip]);
}
function log_student_activity(PDO $pdo, int $studentId, string $action, string $details = ''): void {
  log_portal_activity($pdo, 'student_activity_logs', 'student_id', $studentId, $action, $details);
}
function log_lecturer_activity(PDO $pdo, int $lecturerId, string $action, string $details = ''): void {
  log_portal_activity($pdo, 'lecturer_activity_logs', 'lecturer_id', $lecturerId, $action, $details);
}
function flash(string $message, string $type='success'): void { $_SESSION['flash']=['message'=>$message,'type'=>$type]; }
function get_flash(): ?array { $f=$_SESSION['flash'] ?? null; unset($_SESSION['flash']); return $f; }
