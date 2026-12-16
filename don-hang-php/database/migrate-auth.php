<?php
declare(strict_types=1);

// Cập nhật bảng người dùng hiện có; không tạo thêm bảng và không xóa dữ liệu.
if (PHP_SAPI !== 'cli') { http_response_code(403); exit('Chỉ chạy qua CLI.'); }
require dirname(__DIR__) . '/app/Support/Database.php';
$db = connectDatabase();
if ((int) $db->query('SELECT COUNT(*) FROM (SELECT email FROM nguoi_dung GROUP BY email HAVING COUNT(*)>1) duplicates')->fetchColumn() > 0) {
    throw new RuntimeException('Có email trùng trong bảng người dùng. Cần xử lý trước khi bật đăng ký/quên mật khẩu.');
}
$columns = array_column($db->query('SHOW COLUMNS FROM nguoi_dung')->fetchAll(), 'Field');
$changes = [];
if (!in_array('reset_token_hash', $columns, true)) $changes[] = 'ADD COLUMN reset_token_hash CHAR(64) NULL';
if (!in_array('reset_expires_at', $columns, true)) $changes[] = 'ADD COLUMN reset_expires_at DATETIME NULL';
if (!in_array('auth_version', $columns, true)) $changes[] = 'ADD COLUMN auth_version INT UNSIGNED NOT NULL DEFAULT 1';
$indexes = array_column($db->query('SHOW INDEX FROM nguoi_dung')->fetchAll(), 'Key_name');
if (!in_array('uq_nguoi_dung_email', $indexes, true)) $changes[] = 'ADD UNIQUE KEY uq_nguoi_dung_email (email)';
if (!in_array('idx_reset_token_hash', $indexes, true)) $changes[] = 'ADD INDEX idx_reset_token_hash (reset_token_hash)';
if ($changes) $db->exec('ALTER TABLE nguoi_dung ' . implode(', ', $changes));
echo "Đã cập nhật chức năng tài khoản. Không tạo thêm bảng.\n";
