<?php
$orders = $workspace['orders'];
$summary = orderStatistics($orders);
$statuses = $summary['statuses'];
$revenueDays = dailyRevenue($orders);
$peakRevenue = max(1, ...array_column($revenueDays, 'value'));
$latestOrders = array_slice($orders, 0, 5);
$lowStockLimit = 10;
$lowStock = array_filter(
    $workspace['products'],
    fn ($product) => (int) $product['so_luong_ton_kho'] <= $lowStockLimit,
);
usort(
    $lowStock,
    fn ($first, $second) => (int) $first['so_luong_ton_kho'] <=> (int) $second['so_luong_ton_kho'],
);
$overviewCards = [
    ['Tổng đơn hàng', $summary['count'], 'box', 'Xem danh sách', pageUrl('orders')],
    ['Chờ xác nhận', $statuses['pending'], 'clock', 'Xem đơn cần xử lý', pageUrl('orders', ['status' => 'pending'])],
    ['Đang giao', $statuses['shipping'], 'truck', 'Theo dõi giao hàng', pageUrl('orders', ['status' => 'shipping'])],
    ['Doanh thu hoàn tất', money($summary['revenue']), 'wallet', 'Xem báo cáo', pageUrl('reports')],
];
?>
<section class="stats overview-stats" aria-label="Chỉ số của tất cả đơn hàng">
    <?php foreach ($overviewCards as [$label, $value, $symbol, $linkLabel, $href]): ?>
        <a class="stat overview-stat" href="<?= e($href) ?>">
            <div class="stat-head"><span class="stat-icon"><?= icon($symbol) ?></span><?= e($label) ?></div>
            <strong class="stat-value"><?= e($value) ?></strong>
            <span class="overview-stat-link"><?= e($linkLabel) ?> <span aria-hidden="true">→</span></span>
        </a>
    <?php endforeach; ?>
</section>

<div class="overview-grid">
    <section class="panel overview-panel" aria-labelledby="overview-revenue-title">
        <div class="panel-top">
            <div>
                <h2 id="overview-revenue-title">Doanh thu 7 ngày gần đây</h2>
                <p class="overview-caption">Đơn hoàn tất, theo ngày đặt hàng</p>
            </div>
            <a class="text-link" href="<?= e(pageUrl('reports')) ?>">Xem báo cáo →</a>
        </div>
        <ul class="overview-chart" aria-label="Doanh thu từng ngày">
            <?php foreach ($revenueDays as $day): ?>
                <?php
                $value = $day['value'];
                $height = (int) round(100 * $value / $peakRevenue);
                $chartLabel = $value >= 1000 && $value < 1000000
                    ? round($value / 1000) . 'k'
                    : shortMoney($value);
                ?>
                <li>
                    <span class="overview-chart-value" title="<?= e(money($value)) ?>">
                        <span class="screen-reader"><?= e(money($value)) ?></span>
                        <span aria-hidden="true"><?= e($chartLabel) ?></span>
                    </span>
                    <span class="overview-chart-track" aria-hidden="true">
                        <span class="overview-chart-bar" style="--bar-height: <?= $height ?>%"></span>
                    </span>
                    <span><?= e($day['label']) ?></span>
                </li>
            <?php endforeach; ?>
        </ul>
    </section>

    <section class="panel overview-panel" aria-labelledby="overview-status-title">
        <div class="panel-top">
            <h2 id="overview-status-title">Trạng thái đơn hàng</h2>
        </div>
        <ul class="overview-rows">
            <?php foreach ($statuses as $status => $count): ?>
                <li>
                    <a class="overview-status-link" href="<?= e(pageUrl('orders', ['status' => $status])) ?>">
                        <?= statusBadge($status) ?>
                        <strong><?= $count ?> đơn</strong>
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>
    </section>

    <section class="panel overview-panel" aria-labelledby="overview-orders-title">
        <div class="panel-top">
            <h2 id="overview-orders-title">Đơn hàng mới nhất</h2>
            <a class="text-link" href="<?= e(pageUrl('orders')) ?>">Xem tất cả →</a>
        </div>
        <?php if ($latestOrders): ?>
            <ul class="overview-rows">
                <?php foreach ($latestOrders as $order): ?>
                    <li class="overview-order-row">
                        <div class="overview-order-name">
                            <a class="order-code" href="<?= e(pageUrl('order-detail', ['id' => $order['id']])) ?>">
                                #<?= e(orderCode($order['id'])) ?>
                            </a>
                            <span><?= e($order['khach_hang_ten']) ?></span>
                        </div>
                        <?= statusBadge($order['trang_thai']) ?>
                        <strong class="overview-order-total"><?= e(money($order['tong_tien_don_hang'])) ?></strong>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php else: ?>
            <p class="overview-caption">Chưa có đơn hàng.</p>
        <?php endif; ?>
    </section>

    <section class="panel overview-panel" aria-labelledby="overview-stock-title">
        <div class="panel-top">
            <div>
                <h2 id="overview-stock-title">Sản phẩm sắp hết hàng</h2>
                <p class="overview-caption"><?= count($lowStock) ?> sản phẩm còn tối đa <?= $lowStockLimit ?> trong kho</p>
            </div>
            <a class="text-link" href="<?= e(pageUrl('products')) ?>">Xem kho →</a>
        </div>
        <?php if ($lowStock): ?>
            <ul class="overview-rows">
                <?php foreach (array_slice($lowStock, 0, 5) as $product): ?>
                    <?php $quantity = (int) $product['so_luong_ton_kho']; ?>
                    <li class="overview-stock-row">
                        <span><?= e($product['ten_sp']) ?></span>
                        <strong class="badge <?= $quantity === 0 ? 'cancelled' : 'pending' ?>">
                            <?= $quantity === 0 ? 'Hết hàng' : 'Còn ' . $quantity ?>
                        </strong>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php else: ?>
            <p class="overview-caption">Không có sản phẩm sắp hết hàng.</p>
        <?php endif; ?>
    </section>
</div>
