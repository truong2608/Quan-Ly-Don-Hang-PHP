<?php
declare(strict_types=1);

// Tạo/sửa/trạng thái đơn và tồn kho được lưu trong cùng một transaction.
function saveOrder(PDO $db, array $data): array
{
    $orderId = empty($data['id']) ? 0 : inputInteger($data['id']);
    $customerId = inputInteger($data['khach_hang_id'] ?? 0);
    $shippingAddress = inputString($data, 'dia_chi_giao_hang');
    $note = inputString($data, 'ghi_chu', 1000, false);
    $items = $data['items'] ?? [];
    if (!is_array($items) || count($items) < 1 || count($items) > 100) {
        validationError('Đơn hàng cần từ 1 đến 100 dòng sản phẩm.');
    }
    $quantities = [];
    foreach ($items as $item) {
        $productId = inputInteger($item['sp_id'] ?? 0);
        $quantity = inputInteger($item['so_luong'] ?? 0, 1, 9999);
        $quantities[$productId] = ($quantities[$productId] ?? 0) + $quantity;
        if ($quantities[$productId] > 9999) {
            validationError('Số lượng tối đa 9.999 cho mỗi sản phẩm.');
        }
    }
    ksort($quantities);
    $db->beginTransaction();
    if (!executeQuery($db, 'SELECT id FROM khach_hang WHERE id=? FOR UPDATE', [$customerId])->fetch()) {
        validationError('Khách hàng không tồn tại.');
    }
    $previousPrices = [];
    if ($orderId) {
        $order = executeQuery($db, 'SELECT * FROM don_hang WHERE id=? FOR UPDATE', [$orderId])->fetch();
        if (!$order || $order['trang_thai'] !== 'pending') {
            validationError('Chỉ được sửa đơn đang chờ xác nhận.');
        }
        foreach (
            executeQuery($db, 'SELECT sp_id,don_gia FROM chi_tiet_don_hang WHERE don_hang_id=?', [
                $orderId,
            ])->fetchAll()
            as $oldItem
        ) {
            $previousPrices[$oldItem['sp_id']] = (int) $oldItem['don_gia'];
        }
        restoreOrderStock($db, $orderId);
        executeQuery($db, 'DELETE FROM chi_tiet_don_hang WHERE don_hang_id=?', [$orderId]);
    }
    $orderLines = [];
    $total = 0;
    foreach ($quantities as $productId => $quantity) {
        $product = executeQuery($db, 'SELECT * FROM san_pham WHERE id=? FOR UPDATE', [$productId])->fetch();
        if (!$product) {
            validationError('Sản phẩm không tồn tại.');
        }
        if ($product['so_luong_ton_kho'] < $quantity) {
            validationError("{$product['ten_sp']} chỉ còn {$product['so_luong_ton_kho']} sản phẩm.");
        }
        $price = $previousPrices[$productId] ?? (int) $product['gia'];
        $lineTotal = $price * $quantity;
        $total += $lineTotal;
        if ($total > 999999999999) {
            validationError('Tổng đơn hàng quá lớn.');
        }
        $orderLines[] = [$productId, $product['ten_sp'], $quantity, $price, $lineTotal];
        executeQuery($db, 'UPDATE san_pham SET so_luong_ton_kho=so_luong_ton_kho-? WHERE id=?', [
            $quantity,
            $productId,
        ]);
    }
    if ($orderId) {
        executeQuery(
            $db,
            'UPDATE don_hang SET khach_hang_id=?,dia_chi_giao_hang=?,ghi_chu=?,tong_tien_don_hang=? WHERE id=?',
            [$customerId, $shippingAddress, $note, $total, $orderId],
        );
    } else {
        executeQuery(
            $db,
            'INSERT INTO don_hang (nguoi_dung_id,khach_hang_id,tong_tien_don_hang,dia_chi_giao_hang,ghi_chu,lich_su) VALUES (?,?,?,?,?,?)',
            [$_SESSION['user']['id'], $customerId, $total, $shippingAddress, $note, '[]'],
        );
        $orderId = (int) $db->lastInsertId();
    }
    foreach ($orderLines as $line) {
        executeQuery(
            $db,
            'INSERT INTO chi_tiet_don_hang (don_hang_id,sp_id,ten_sp_luc_dat,so_luong,don_gia,tong_tien) VALUES (?,?,?,?,?,?)',
            array_merge([$orderId], $line),
        );
    }
    appendOrderHistory(
        $db,
        $orderId,
        'pending',
        empty($data['id'])
            ? 'Tạo đơn hàng và giữ hàng trong kho.'
            : 'Cập nhật đơn hàng và điều chỉnh tồn kho.',
    );
    $db->commit();
    return ['ok' => true, 'id' => $orderId];
}

function mutateOrder(PDO $db, array $data, string $action): array
{
    $orderId = inputInteger($data['id'] ?? 0);
    $db->beginTransaction();
    $order = executeQuery($db, 'SELECT * FROM don_hang WHERE id=? FOR UPDATE', [$orderId])->fetch();
    if (!$order) {
        validationError('Không tìm thấy đơn hàng.');
    }
    if ($action === 'delete_order') {
        requireAdmin();
        if (!in_array($order['trang_thai'], ['pending', 'cancelled'], true)) {
            validationError('Chỉ xóa đơn chờ xác nhận hoặc đã hủy.');
        }
        if ($order['trang_thai'] === 'pending') {
            restoreOrderStock($db, $orderId);
        }
        executeQuery($db, 'DELETE FROM don_hang WHERE id=?', [$orderId]);
    } else {
        $nextStatus = (string) ($data['status'] ?? '');
        $allowedTransitions = [
            'pending' => ['confirmed', 'cancelled'],
            'confirmed' => ['shipping', 'cancelled'],
            'shipping' => ['completed'],
            'completed' => [],
            'cancelled' => [],
        ];
        if (!in_array($nextStatus, $allowedTransitions[$order['trang_thai']], true)) {
            validationError('Chuyển trạng thái không hợp lệ. Hãy tải lại dữ liệu.');
        }
        $reason = $nextStatus === 'cancelled' ? inputString($data, 'reason', 500) : '';
        if ($nextStatus === 'cancelled') {
            restoreOrderStock($db, $orderId);
        }
        executeQuery($db, 'UPDATE don_hang SET trang_thai=? WHERE id=?', [$nextStatus, $orderId]);
        appendOrderHistory(
            $db,
            $orderId,
            $nextStatus,
            $nextStatus === 'cancelled'
                ? 'Hủy đơn, hoàn kho. Lý do: ' . $reason
                : 'Chuyển trạng thái đơn hàng.',
        );
    }
    $db->commit();
    return ['ok' => true];
}

// Lịch sử và tồn kho của đơn hàng

// Các hàm này được gọi trong transaction của đơn hàng.
function appendOrderHistory(PDO $db, int $orderId, string $status, string $note): void
{
    // Nhật ký thuộc chính đơn hàng, không tạo bảng thứ sáu.
    $historyJson = executeQuery($db, 'SELECT lich_su FROM don_hang WHERE id=? FOR UPDATE', [
        $orderId,
    ])->fetchColumn();
    $entries = json_decode($historyJson ?: '[]', true, 512, JSON_THROW_ON_ERROR);
    $entries[] = [
        'nguoi_dung_id' => $_SESSION['user']['id'],
        'ho_ten' => $_SESSION['user']['ho_ten'],
        'trang_thai' => $status,
        'noi_dung' => $note,
        'thoi_gian' => date('Y-m-d H:i:s'),
    ];
    executeQuery($db, 'UPDATE don_hang SET lich_su=? WHERE id=?', [
        json_encode($entries, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
        $orderId,
    ]);
}

function restoreOrderStock(PDO $db, int $orderId): void
{
    $items = executeQuery(
        $db,
        'SELECT sp_id,so_luong FROM chi_tiet_don_hang WHERE don_hang_id=? ORDER BY sp_id',
        [$orderId],
    )->fetchAll();
    foreach ($items as $item) {
        executeQuery($db, 'UPDATE san_pham SET so_luong_ton_kho=so_luong_ton_kho+? WHERE id=?', [
            $item['so_luong'],
            $item['sp_id'],
        ]);
    }
}
