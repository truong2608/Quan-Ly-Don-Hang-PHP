<?php
declare(strict_types=1);

function orderFilters(array $query): array
{
    $status = requestText($query, 'status', 'all');
    if (!isset(statusLabels()[$status])) {
        $status = 'all';
    }
    $from = requestText($query, 'from');
    $to = requestText($query, 'to');
    foreach ([$from, $to] as $date) {
        if (
            $date !== '' &&
            (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) || date('Y-m-d', strtotime($date)) !== $date)
        ) {
            validationError('Ngày lọc không hợp lệ.');
        }
    }
    if ($from !== '' && $to !== '' && $from > $to) {
        validationError('Ngày bắt đầu phải trước hoặc bằng ngày kết thúc.');
    }
    $sort = requestText($query, 'sort', 'newest');
    return [
        'status' => $status,
        'q' => requestText($query, 'q'),
        'from' => $from,
        'to' => $to,
        'sort' => in_array($sort, ['newest', 'oldest', 'value'], true) ? $sort : 'newest',
    ];
}

function filterOrders(array $orders, array $filters): array
{
    $rows = array_values(
        array_filter($orders, function ($order) use ($filters) {
            $day = substr($order['ngay_dat_hang'], 0, 10);
            $haystack = orderCode($order['id']) . ' ' . $order['khach_hang_ten'] . ' ' . $order['sdt'];
            $matchesStatus = $filters['status'] === 'all' || $order['trang_thai'] === $filters['status'];
            $matchesFrom = $filters['from'] === '' || $day >= $filters['from'];
            $matchesTo = $filters['to'] === '' || $day <= $filters['to'];
            $matchesKeyword = $filters['q'] === '' || mb_stripos($haystack, $filters['q']) !== false;
            return $matchesStatus && $matchesFrom && $matchesTo && $matchesKeyword;
        }),
    );
    usort(
        $rows,
        fn($a, $b) => match ($filters['sort']) {
            'oldest' => (int) $a['id'] <=> (int) $b['id'],
            'value' => (int) $b['tong_tien_don_hang'] <=> (int) $a['tong_tien_don_hang'],
            default => (int) $b['id'] <=> (int) $a['id'],
        },
    );
    return $rows;
}

function orderStatistics(array $orders): array
{
    $counts = array_fill_keys(array_keys(statusLabels()), 0);
    $revenue = 0;
    foreach ($orders as $order) {
        $counts[$order['trang_thai']]++;
        if ($order['trang_thai'] === 'completed') {
            $revenue += (int) $order['tong_tien_don_hang'];
        }
    }
    return ['count' => count($orders), 'statuses' => $counts, 'revenue' => $revenue];
}

function dailyRevenue(array $orders): array
{
    $days = [];
    for ($offset = 6; $offset >= 0; $offset--) {
        $day = date('Y-m-d', strtotime("-$offset days"));
        $days[$day] = ['label' => date('d/m', strtotime($day)), 'value' => 0];
    }
    foreach ($orders as $order) {
        $day = substr($order['ngay_dat_hang'], 0, 10);
        if ($order['trang_thai'] === 'completed' && isset($days[$day])) {
            $days[$day]['value'] += (int) $order['tong_tien_don_hang'];
        }
    }
    return $days;
}

function exportOrdersCsv(array $orders): never
{
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="don-hang-' . date('Y-m-d') . '.csv"');
    $stream = fopen('php://output', 'w');
    fwrite($stream, "\xEF\xBB\xBF");
    fputcsv(
        $stream,
        ['Mã đơn', 'Khách hàng', 'Điện thoại', 'Ngày đặt', 'Tổng tiền VND', 'Trạng thái', 'Địa chỉ giao'],
        ',',
        '"',
        '',
    );
    foreach ($orders as $order) {
        $row = [
            orderCode($order['id']),
            $order['khach_hang_ten'],
            $order['sdt'],
            $order['ngay_dat_hang'],
            $order['tong_tien_don_hang'],
            statusLabels()[$order['trang_thai']],
            $order['dia_chi_giao_hang'],
        ];
        $row = array_map(
            fn($cell) => preg_match('/^[=+@\-\t\r\n]/', (string) $cell) ? "'" . $cell : $cell,
            $row,
        );
        fputcsv($stream, $row, ',', '"', '');
    }
    fclose($stream);
    exit();
}
