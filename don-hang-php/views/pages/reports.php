<?php
$reportFilters = array_merge($filters, ['status' => 'all', 'q' => '']);
$rows = filterOrders($workspace['orders'], $reportFilters);
$statsOrders = $rows;
?>
<p class="notice">Doanh thu chỉ tính đơn <strong>hoàn tất</strong>. Báo cáo phân nhóm theo <strong>ngày đặt hàng</strong>; đơn đã hủy không tạo doanh thu.</p>
<?php
require __DIR__ . '/../partials/order-filters.php';
require __DIR__ . '/../partials/stats.php';
?>
<?php
$days = dailyRevenue($rows);
$max = max(1, ...array_column($days, 'value'));
$ranking = [];
foreach ($rows as $order) {
    if ($order['trang_thai'] !== 'completed') {
        continue;
    }
    foreach ($order['items'] as $item) {
        $pid = $item['sp_id'];
        $ranking[$pid] ??= ['name' => $item['ten_sp_luc_dat'], 'quantity' => 0, 'total' => 0];
        $ranking[$pid]['quantity'] += (int) $item['so_luong'];
        $ranking[$pid]['total'] += (int) $item['tong_tien'];
    }
}
usort($ranking, fn($a, $b) => $b['total'] <=> $a['total']);
?>
<div class="report-grid"><section class="panel"><div class="panel-top"><h3>Doanh thu theo ngày đặt hàng</h3><span class="muted small">7 ngày gần đây, trong bộ lọc</span></div><div class="chart"><?php foreach (
    $days
    as $day
): ?><div class="chart-col"><small><?= $day['value']
    ? shortMoney($day['value'])
    : '0 ₫' ?></small><div class="bar" style="height:<?= max(
    2,
    (int) round(($day['value'] / $max) * 155),
) ?>px" title="<?= e(money($day['value'])) ?>"></div><span><?= e(
    $day['label'],
) ?></span></div><?php endforeach; ?></div></section><section class="panel"><div class="panel-top"><h3>Sản phẩm tạo doanh thu cao nhất</h3></div><?php
foreach (array_slice($ranking, 0, 5) as $i => $product): ?><div class="rank-row"><span class="rank">0<?= $i +
    1 ?></span><div class="rank-content"><strong><?= e(
    $product['name'],
) ?></strong><div class="person-sub"><?= $product[
    'quantity'
] ?> sản phẩm đã bán</div><div class="rank-track"><div class="rank-fill" style="width:<?= (int) round(
     ($product['total'] / max(1, $ranking[0]['total'])) * 100,
 ) ?>%"></div></div></div><span class="amount"><?= shortMoney(
    $product['total'],
) ?></span></div><?php endforeach;
if (!$ranking): ?><p class="empty">Chưa có đơn hoàn tất trong khoảng này.</p><?php endif;
?></section></div>
<div class="bottom-grid"><section class="panel"><h3>Cơ cấu trạng thái đơn hàng</h3><?php foreach (
    statusLabels()
    as $status => $label
): ?><div class="stock-row"><?= statusBadge($status) ?><strong><?= $summary['statuses'][
    $status
] ?> đơn</strong></div><?php endforeach; ?></section><section class="panel"><h3>Chỉ số vận hành</h3><div class="stock-row"><span>Giá trị trung bình / đơn hoàn tất</span><strong><?= money(
    $summary['statuses']['completed'] ? round($summary['revenue'] / $summary['statuses']['completed']) : 0,
) ?></strong></div><div class="stock-row"><span>Tỷ lệ hoàn tất</span><strong><?= $summary['count']
    ? round(($summary['statuses']['completed'] / $summary['count']) * 100)
    : 0 ?>%</strong></div><div class="stock-row"><span>Tỷ lệ hủy đơn</span><strong><?= $summary['count']
    ? round(($summary['statuses']['cancelled'] / $summary['count']) * 100)
    : 0 ?>%</strong></div><p class="sub">Tỷ lệ tính trên tổng đơn trong khoảng ngày đặt đã chọn.</p></section></div>
