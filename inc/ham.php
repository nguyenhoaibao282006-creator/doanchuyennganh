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

/**
 * Kiểm tra & lưu nhiều ảnh upload (JPG/PNG/WebP, tối đa 2 MB/ảnh, tối đa $toiDa ảnh).
 * Trả về [danh_sach_ten_file, thong_bao_loi_hoac_null].
 */
function luuNhieuAnhUpload(array $files, string $thuMucUploads, int $toiDa = 6): array
{
    if (empty($files) || !isset($files['name'])) {
        return [[], null];
    }

    $names = is_array($files['name']) ? $files['name'] : [$files['name']];
    $tmps  = is_array($files['tmp_name']) ? $files['tmp_name'] : [$files['tmp_name']];
    $errs  = is_array($files['error']) ? $files['error'] : [$files['error']];
    $sizes = is_array($files['size']) ? $files['size'] : [$files['size']];

    $hopLe = [];
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $map   = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];

    foreach ($names as $i => $tenGoc) {
        $err = $errs[$i] ?? UPLOAD_ERR_NO_FILE;
        if ($err === UPLOAD_ERR_NO_FILE) {
            continue;
        }
        if (count($hopLe) >= $toiDa) {
            return [[], "Chỉ được tải lên tối đa $toiDa ảnh cùng lúc."];
        }
        if ($err !== UPLOAD_ERR_OK || ($sizes[$i] ?? 0) > 2 * 1024 * 1024) {
            return [[], 'Có ảnh tải lên bị lỗi hoặc vượt quá 2 MB.'];
        }
        $mime = $finfo->file($tmps[$i]);
        if (!isset($map[$mime])) {
            return [[], 'Chỉ chấp nhận tệp ảnh thật định dạng JPG, PNG hoặc WebP.'];
        }
        $hopLe[] = ['tmp' => $tmps[$i], 'ext' => $map[$mime]];
    }

    $daLuu = [];
    foreach ($hopLe as $item) {
        $tenMoi = bin2hex(random_bytes(16)) . '.' . $item['ext'];
        if (move_uploaded_file($item['tmp'], rtrim($thuMucUploads, '/\\') . DIRECTORY_SEPARATOR . $tenMoi)) {
            $daLuu[] = $tenMoi;
        }
    }
    return [$daLuu, null];
}
