<?php
/**
 * Tạo bcrypt hash để lưu vào TAI_KHOAN.MatKhau (đúng định dạng password_verify() cần).
 * CHỈ chạy bằng dòng lệnh (không mở được qua trình duyệt):
 *     php tools/taohash.php "MatKhauMoi123"
 * Rồi dán kết quả vào SQL:
 *     UPDATE TAI_KHOAN SET MatKhau = '<hash>' WHERE TenDangNhap = 'admin';
 */
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
$mk = $argv[1] ?? '';
if ($mk === '') { fwrite(STDERR, "Cách dùng: php tools/taohash.php \"mat_khau\"\n"); exit(1); }
echo password_hash($mk, PASSWORD_DEFAULT), PHP_EOL;
