<?php
$summary = orderStatistics($statsOrders);
$cards = [
    ['Tổng đơn hàng', $summary['count'], 'box', 'Tất cả đơn trong phạm vi hiển thị'],
    ['Chờ xác nhận', $summary['statuses']['pending'], 'clock', 'Cần kiểm tra và xác nhận'],
    ['Đang giao hàng', $summary['statuses']['shipping'], 'truck', 'Theo dõi tiến độ giao hàng'],
    [
        'Doanh thu hoàn tất',
        shortMoney($summary['revenue']),
        'wallet',
        'Từ ' . $summary['statuses']['completed'] . ' đơn đã hoàn tất',
    ],
];
?>
<div class="stats"><?php foreach (
    $cards
    as [$label, $value, $symbol, $foot]
): ?><article class="stat"><div class="stat-head"><span class="stat-icon"><?= icon($symbol) ?></span><?= e(
    $label,
) ?></div><div class="stat-middle"><div class="stat-value"><?= e(
    $value,
) ?></div></div><div class="stat-foot"><?=
icon('calendar') . e($foot)
?></div></article><?php endforeach; ?></div>
