<?php
// Chỉ được chạy qua CLI; không mở cài đặt dữ liệu từ trình duyệt.
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Chỉ chạy qua CLI.');
}
date_default_timezone_set('Asia/Ho_Chi_Minh');
$c = require dirname(__DIR__) . '/config/database.php';
$db = new PDO(
    "mysql:host={$c['host']};port={$c['port']};dbname={$c['name']};charset=utf8mb4",
    $c['user'],
    $c['pass'],
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION],
);
$db->exec("SET time_zone = '+07:00'");
if ((int) $db->query('SELECT COUNT(*) FROM nguoi_dung')->fetchColumn() > 0) {
    exit("Đã có dữ liệu. Không ghi đè.\n");
}
$db->beginTransaction();
try {
    $q = $db->prepare(
        'INSERT INTO nguoi_dung (ten_dang_nhap,mat_khau,ho_ten,email,vai_tro) VALUES (?,?,?,?,?)',
    );
    $q->execute([
        'admin',
        password_hash('Admin@123', PASSWORD_DEFAULT),
        'Nguyễn Lâm Nguyên',
        'admin@example.com',
        'admin',
    ]);
    $q->execute([
        'nhanvien',
        password_hash('Staff@123', PASSWORD_DEFAULT),
        'Trần Minh Anh',
        'staff@example.com',
        'staff',
    ]);
    $customers = [
        ['Nguyễn Minh Anh', '0901234567', 'minhanh@example.com', '28 Nguyễn Trãi, Thanh Xuân, Hà Nội'],
        ['Trần Hoàng Nam', '0912345678', 'hoangnam@example.com', '120 Cầu Giấy, Hà Nội'],
        ['Lê Thu Hà', '0923456789', 'thuha@example.com', '45 Lê Lợi, Quận 1, TP. Hồ Chí Minh'],
        ['Phạm Đức Huy', '0934567890', 'duchuy@example.com', '16 Hai Bà Trưng, Đà Nẵng'],
        ['Vũ Phương Linh', '0945678901', 'phuonglinh@example.com', '85 Kim Mã, Ba Đình, Hà Nội'],
        ['Đỗ Quang Minh', '0956789012', 'quangminh@example.com', '52 Trần Phú, Hải Phòng'],
        ['Bùi Ngọc Mai', '0967890123', 'ngocmai@example.com', '90 Nguyễn Huệ, TP. Hồ Chí Minh'],
        ['Hoàng Tuấn Anh', '0978901234', 'tuananh@example.com', '36 Xuân Thủy, Hà Nội'],
    ];
    $q = $db->prepare('INSERT INTO khach_hang (ho_ten,sdt,email,dia_chi) VALUES (?,?,?,?)');
    foreach ($customers as $row) {
        $q->execute($row);
    }
    $products = [
        ['Bàn phím cơ K68', 890000, 38, 'Bàn phím 68 phím, kết nối Bluetooth.'],
        ['Chuột không dây M350', 420000, 54, 'Chuột không dây nhỏ gọn.'],
        ['Tai nghe Studio H7', 1250000, 21, 'Tai nghe chụp tai, âm thanh cân bằng.'],
        ['Đế laptop nhôm A1', 350000, 7, 'Đế nâng laptop bằng hợp kim nhôm.'],
        ['Hub USB-C 6 trong 1', 650000, 16, 'Hub đa cổng cho góc làm việc.'],
        ['Lót chuột Desk Mat', 190000, 63, 'Lót bàn 80 × 30 cm.'],
        ['Webcam Full HD C2', 790000, 4, 'Webcam độ phân giải Full HD.'],
        ['Đèn bàn Focus', 560000, 12, 'Đèn LED điều chỉnh độ sáng.'],
    ];
    $q = $db->prepare('INSERT INTO san_pham (ten_sp,gia,so_luong_ton_kho,mo_ta) VALUES (?,?,?,?)');
    foreach ($products as $row) {
        $q->execute($row);
    }
    $statuses = [
        'pending',
        'confirmed',
        'shipping',
        'completed',
        'completed',
        'cancelled',
        'pending',
        'shipping',
        'completed',
        'confirmed',
        'pending',
        'completed',
        'completed',
        'cancelled',
        'completed',
        'pending',
        'completed',
        'shipping',
    ];
    foreach ($statuses as $i => $status) {
        $cid = ($i % 8) + 1;
        $pid = ($i % 8) + 1;
        $qty = ($i % 3) + 1;
        $total = $products[$pid - 1][1] * $qty;
        $date = date('Y-m-d H:i:s', strtotime('-' . (int) floor($i / 2) . ' days') - ($i % 5) * 3600);
        $q = $db->prepare(
            'INSERT INTO don_hang (nguoi_dung_id,khach_hang_id,ngay_dat_hang,tong_tien_don_hang,trang_thai,dia_chi_giao_hang,ghi_chu,lich_su) VALUES (?,?,?,?,?,?,?,?)',
        );
        $q->execute([
            ($i % 2) + 1,
            $cid,
            $date,
            $total,
            $status,
            $customers[$cid - 1][3],
            $i % 3 === 0 ? 'Gọi khách trước khi giao.' : '',
            '[]',
        ]);
        $id = $db->lastInsertId();
        $db->prepare(
            'INSERT INTO chi_tiet_don_hang (don_hang_id,sp_id,ten_sp_luc_dat,so_luong,don_gia,tong_tien) VALUES (?,?,?,?,?,?)',
        )->execute([$id, $pid, $products[$pid - 1][0], $qty, $products[$pid - 1][1], $total]);
        // Số tồn trong danh mục là số có thể bán; dữ liệu mẫu đã trừ phần giữ cho đơn hiện có.
        $flow = ['pending'];
        if ($status === 'cancelled') {
            $flow[] = 'cancelled';
        } else {
            foreach (['confirmed', 'shipping', 'completed'] as $s) {
                if ($status === 'pending') {
                    break;
                }
                $flow[] = $s;
                if ($s === $status) {
                    break;
                }
            }
        }
        $hist = [];
        foreach ($flow as $j => $step) {
            $hist[] = [
                'nguoi_dung_id' => ($i % 2) + 1,
                'ho_ten' => $i % 2 ? 'Trần Minh Anh' : 'Nguyễn Lâm Nguyên',
                'trang_thai' => $step,
                'noi_dung' =>
                    $step === 'cancelled'
                        ? 'Khách đổi nhu cầu. Đã hoàn kho.'
                        : ($step === 'pending'
                            ? 'Tạo đơn hàng và giữ hàng trong kho.'
                            : 'Chuyển trạng thái đơn hàng.'),
                'thoi_gian' => date('Y-m-d H:i:s', strtotime($date) + $j * 600),
            ];
        }
        $db->prepare('UPDATE don_hang SET lich_su=? WHERE id=?')->execute([
            json_encode($hist, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
            $id,
        ]);
    }
    $db->commit();
    echo "Đã tạo dữ liệu mẫu. admin / Admin@123; nhanvien / Staff@123\n";
} catch (Throwable $e) {
    $db->rollBack();
    throw $e;
}
