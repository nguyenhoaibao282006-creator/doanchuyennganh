<?php
/**
 * inc/ham.php — Các hàm tiện ích dùng chung (e, vnd, chuoi, traJson, ghiLogBaoMat)
 */

function e(mixed $s): string
{
    return htmlspecialchars((string) $s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function vnd(int|float $tien): string
{
    if ($tien >= 1000000) {
        $tr = $tien / 1000000;
        $str = rtrim(rtrim(number_format($tr, 2, '.', ''), '0'), '.');
        return $str . ' triệu';
    }
    return number_format($tien, 0, ',', '.') . ' đ';
}

// ?q[]=ao gửi lên mảng: chỉ nhận chuỗi, mảng -> ''
function chuoi(mixed $v): string
{
    return is_string($v) ? $v : '';
}

function traJson(mixed $duLieu, int $ma = 200): never
{
    http_response_code($ma);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($duLieu, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

// Một sự kiện bảo mật = một dòng trong logs/bao-mat.log
function ghiLogBaoMat(string $suKien, array $chiTiet = []): void
{
    $chiTiet += [
        'ip'  => $_SERVER['REMOTE_ADDR'] ?? '-',
        'uid' => $_SESSION['uid'] ?? null,
    ];
    $json = json_encode($chiTiet, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    $dong = date('Y-m-d H:i:s') . " $suKien $json";
    error_log($dong . PHP_EOL, 3, __DIR__ . '/../logs/bao-mat.log');
}
