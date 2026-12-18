<?php
/**
 * inc/kiem-tra.php — Kiểm tra dữ liệu phòng trọ dùng chung cho trang thêm và trang sửa
 */

function kiemTraPhong(array $vao, array $idDanhMuc, array $idQuan): array
{
    $tienIchRaw = $vao['tien_ich'] ?? '';
    if (is_array($tienIchRaw)) {
        $sachTi = array_values(array_filter(array_map(fn($x) => trim(chuoi($x)), $tienIchRaw), fn($x) => $x !== ''));
        $tienIchStr = implode(', ', $sachTi);
    } else {
        $tienIchStr = trim(chuoi($tienIchRaw));
    }

    $tinhTrang = chuoi($vao['tinh_trang_thue'] ?? 'con_trong');
    if (!in_array($tinhTrang, ['con_trong', 'da_coc', 'da_thue'], true)) {
        $tinhTrang = 'con_trong';
    }

    $viDoRaw   = trim(chuoi($vao['vi_do'] ?? ''));
    $kinhDoRaw = trim(chuoi($vao['kinh_do'] ?? ''));

    $du = [
        'tieu_de'         => trim(chuoi($vao['tieu_de'] ?? '')),
        'gia'             => filter_var($vao['gia'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 100000, 'max_range' => 500000000]]),
        'tien_coc'        => filter_var($vao['tien_coc'] ?? 1000000, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 500000000]]),
        'dien_tich'       => filter_var($vao['dien_tich'] ?? '', FILTER_VALIDATE_FLOAT, ['options' => ['min_range' => 5, 'max_range' => 500]]),
        'dia_chi'         => trim(chuoi($vao['dia_chi'] ?? '')),
        'vi_do'           => $viDoRaw === '' ? null : filter_var($viDoRaw, FILTER_VALIDATE_FLOAT, ['options' => ['min_range' => 8, 'max_range' => 24]]),
        'kinh_do'         => $kinhDoRaw === '' ? null : filter_var($kinhDoRaw, FILTER_VALIDATE_FLOAT, ['options' => ['min_range' => 102, 'max_range' => 110]]),
        'danh_muc_id'     => filter_var($vao['danh_muc_id'] ?? '', FILTER_VALIDATE_INT),
        'quan_huyen_id'   => filter_var($vao['quan_huyen_id'] ?? '', FILTER_VALIDATE_INT),
        'gia_dien'        => filter_var($vao['gia_dien'] ?? 3500, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 20000]]),
        'gia_nuoc'        => filter_var($vao['gia_nuoc'] ?? 50000, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 500000]]),
        'phi_wifi'        => filter_var($vao['phi_wifi'] ?? 0, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 1000000]]),
        'phi_rac'         => filter_var($vao['phi_rac'] ?? 20000, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 500000]]),
        'phi_gui_xe'      => filter_var($vao['phi_gui_xe'] ?? 0, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 1000000]]),
        'so_luong_trong'  => filter_var($vao['so_luong_trong'] ?? 1, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 999]]),
        'tinh_trang_thue' => $tinhTrang,
        'video_url'       => trim(chuoi($vao['video_url'] ?? '')),
        'khoang_cach'     => trim(chuoi($vao['khoang_cach'] ?? 'Gần trường ĐH')),
        'tien_ich'        => $tienIchStr,
        'mo_ta'           => trim(chuoi($vao['mo_ta'] ?? '')),
    ];

    $loi = [];
    $len = mb_strlen($du['tieu_de']);
    if ($len < 5 || $len > 200) {
        $loi['tieu_de'] = 'Tiêu đề dài từ 5 – 200 ký tự.';
    }
    if ($du['gia'] === false) {
        $loi['gia'] = 'Giá thuê là số nguyên từ 100.000 đ đến 500.000.000 đ.';
    }
    if ($du['tien_coc'] === false) {
        $loi['tien_coc'] = 'Tiền cọc không hợp lệ.';
    }
    if ($du['dien_tich'] === false) {
        $loi['dien_tich'] = 'Diện tích từ 5 đến 500 m².';
    }
    if (mb_strlen($du['dia_chi']) < 5 || mb_strlen($du['dia_chi']) > 255) {
        $loi['dia_chi'] = 'Địa chỉ chi tiết dài từ 5 – 255 ký tự.';
    }
    if ($du['vi_do'] === false || $du['kinh_do'] === false) {
        $loi['toa_do'] = 'Tọa độ vĩ độ/kinh độ không hợp lệ tại Việt Nam.';
    }
    if (!in_array($du['danh_muc_id'], $idDanhMuc, true)) {
        $loi['danh_muc_id'] = 'Vui lòng chọn loại phòng hợp lệ.';
    }
    if (!in_array($du['quan_huyen_id'], $idQuan, true)) {
        $loi['quan_huyen_id'] = 'Vui lòng chọn quận tại Đà Nẵng.';
    }
    if ($du['gia_dien'] === false) {
        $loi['gia_dien'] = 'Giá điện không hợp lệ (0 – 20.000 đ).';
    }
    if ($du['gia_nuoc'] === false) {
        $loi['gia_nuoc'] = 'Giá nước không hợp lệ (0 – 500.000 đ).';
    }
    if ($du['phi_wifi'] === false || $du['phi_rac'] === false || $du['phi_gui_xe'] === false) {
        $loi['phi_phu'] = 'Chi phí phụ (wifi, rác, gửi xe) phải là số nguyên không âm.';
    }
    if ($du['so_luong_trong'] === false) {
        $loi['so_luong_trong'] = 'Số phòng trống từ 0 – 999.';
    }
    if ($du['video_url'] !== '' && (!filter_var($du['video_url'], FILTER_VALIDATE_URL) || mb_strlen($du['video_url']) > 255)) {
        $loi['video_url'] = 'Liên kết video không hợp lệ.';
    }
    if (mb_strlen($du['khoang_cach']) > 100) {
        $loi['khoang_cach'] = 'Khoảng cách tối đa 100 ký tự.';
    }
    if (mb_strlen($du['tien_ich']) > 255) {
        $loi['tien_ich'] = 'Danh sách tiện ích tối đa 255 ký tự.';
    }
    if (mb_strlen($du['mo_ta']) > 2000) {
        $loi['mo_ta'] = 'Mô tả tối đa 2000 ký tự.';
    }

    if ($du['video_url'] === '') {
        $du['video_url'] = null;
    }

    return [$du, $loi];
}
