<?php
$statsOrders = $workspace['orders'];
require __DIR__ . '/../partials/stats.php';
$rows = filterOrders($workspace['orders'], $filters);
$size = 7;
$current = max(1, min((int) ($_GET['p'] ?? 1), max(1, (int) ceil(count($rows) / $size))));
$mode = requestText($_GET, 'mode') === 'board' ? 'board' : 'list';
$parameters = $filters + ['mode' => $mode];
?>
<div class="order-overview"><div class="overview-note"><?= icon('clock') ?><span><strong><?= $summary[
    'statuses'
]['pending'] ?> đơn chờ xác nhận</strong> · <?= $summary['statuses'][
     'confirmed'
 ] ?> đơn sẵn sàng giao.</span></div><a class="overview-link" href="<?= e(
     pageUrl('orders', ['status' => 'pending']),
 ) ?>">Xử lý đơn chờ →</a></div>
<section class="workspace"><div class="workspace-head"><div><div class="workspace-title"><h2>Tất cả đơn hàng</h2><span class="number"><?= count(
    $workspace['orders'],
) ?> đơn</span></div></div><div class="view-toggle"><a class="<?= $mode ===
 'list'
     ? 'active'
     : '' ?>" href="<?= e(pageUrl('orders', array_merge($parameters, ['mode' => 'list']))) ?>"><?= icon(
    'list',
) ?>Danh sách</a><a class="<?= $mode === 'board' ? 'active' : '' ?>" href="<?= e(
    pageUrl('orders', array_merge($parameters, ['mode' => 'board'])),
) ?>"><?= icon('board') ?>Bảng</a></div></div>
<nav class="tabs"><?php foreach (
    ['all' => 'Tất cả'] + statusLabels()
    as $key => $label
): ?><a class="tab <?= $filters['status'] === $key ? 'active' : '' ?>" href="<?= e(
    pageUrl('orders', array_merge($parameters, ['status' => $key])),
) ?>"><?= e($label) ?><span><?= $key === 'all'
    ? count($workspace['orders'])
    : $summary['statuses'][$key] ?></span></a><?php endforeach; ?></nav>
<?php require __DIR__ . '/../partials/order-filters.php'; ?>
<?php if ($mode === 'board'): ?><div class="board"><?php foreach (
    statusLabels()
    as $status => $label
): ?><div class="board-col"><div class="board-title"><?= statusBadge($status) ?><span class="muted"><?= count(
    array_filter($rows, fn($order) => $order['trang_thai'] === $status),
) ?></span></div><?php foreach (
    $rows
    as $order
):
    if ($order['trang_thai'] !== $status) {
        continue;
    } ?><a class="board-card php-board-card" href="<?= e(
    pageUrl('order-detail', ['id' => $order['id']]),
) ?>"><span class="order-code">#<?= orderCode($order['id']) ?></span><p><?= e(
    $order['khach_hang_ten'],
) ?></p><strong class="amount"><?= money(
    $order['tong_tien_don_hang'],
) ?></strong><div class="board-card-foot"><span><?= dateText(
    $order['ngay_dat_hang'],
) ?></span><span><?= count($order['items']) ?> mặt hàng</span></div></a><?php
endforeach; ?></div><?php endforeach; ?></div>
<?php else: ?><div class="table-wrap"><table class="orders-table"><thead><tr><th>Mã đơn hàng</th><th>Khách hàng</th><th>Sản phẩm</th><th>Ngày đặt</th><th>Giá trị đơn</th><th>Trạng thái</th><th>Thao tác</th></tr></thead><tbody>
<?php foreach (
    array_slice($rows, ($current - 1) * $size, $size)
    as $order
): ?><tr><td data-label="Mã đơn hàng"><div class="order-id-cell"><span class="order-stamp"><?= icon(
    'box',
) ?></span><div><a class="order-code" href="<?= e(
    pageUrl('order-detail', ['id' => $order['id']]),
) ?>">#<?= orderCode($order['id']) ?></a><div class="person-sub"><?= array_sum(
    array_column($order['items'], 'so_luong'),
) ?> sản phẩm</div></div></div></td><td data-label="Khách hàng"><div class="person"><span class="avatar"><?= e(
     initials($order['khach_hang_ten']),
 ) ?></span><div><div class="person-title"><?= e(
    $order['khach_hang_ten'],
) ?></div><div class="person-sub"><?= e(
    $order['sdt'],
) ?></div></div></div></td><td data-label="Sản phẩm"><div class="order-product-name"><?= e(
    $order['items'][0]['ten_sp_luc_dat'] ?? '',
) ?></div><div class="person-sub"><?= count($order['items']) ?> mặt hàng</div></td><td data-label="Ngày đặt"><?= dateText(
     $order['ngay_dat_hang'],
 ) ?><div class="person-sub"><?= date(
    'H:i',
    strtotime($order['ngay_dat_hang']),
) ?></div></td><td data-label="Giá trị đơn" class="amount"><?= money($order['tong_tien_don_hang']) ?></td><td data-label="Trạng thái"><?= statusBadge(
    $order['trang_thai'],
) ?></td><td data-label="Thao tác"><div class="row-actions"><a class="icon-btn" title="Xem chi tiết" href="<?= e(
    pageUrl('order-detail', ['id' => $order['id']]),
) ?>"><?= icon('eye') ?></a><?php
if ($order['trang_thai'] === 'pending'): ?><a class="icon-btn" title="Sửa đơn" href="<?= e(
    pageUrl('order-form', ['id' => $order['id']]),
) ?>"><?= icon('edit') ?></a><?php endif;
if (
    isAdmin() &&
    in_array($order['trang_thai'], ['pending', 'cancelled'], true)
): ?><a class="icon-btn" title="Xóa đơn" href="<?= e(
    pageUrl('confirm', ['action' => 'delete_order', 'id' => $order['id']]),
) ?>"><?= icon('trash') ?></a><?php endif;
?></div></td></tr><?php endforeach; ?>
<?php if (
    !$rows
): ?><tr><td colspan="7" class="empty">Không có đơn hàng phù hợp. Hãy thay đổi bộ lọc.</td></tr><?php endif; ?></tbody></table></div><?php renderPagination(
    'orders',
    count($rows),
    $current,
    $size,
    $parameters,
);endif; ?></section>
<div class="bottom-grid"><section class="panel"><div class="panel-top"><h3><?= icon(
    'clock',
) ?>Hoạt động gần đây</h3></div><?php
$activities = [];
foreach ($workspace['orders'] as $order) {
    foreach ($order['history'] as $event) {
        $activities[] = $event + ['order_id' => $order['id']];
    };
}
usort($activities, fn($a, $b) => strcmp($b['thoi_gian'], $a['thoi_gian']));
foreach (
    array_slice($activities, 0, 3)
    as $event
): ?><div class="activity"><span class="activity-dot"><?= icon(
    'box',
) ?></span><div><p>Đơn <a class="order-code" href="<?= e(
    pageUrl('order-detail', ['id' => $event['order_id']]),
) ?>">#<?= orderCode($event['order_id']) ?></a> · <?= e(
    statusLabels()[$event['trang_thai']],
) ?></p><div class="person-sub"><?= e($event['ho_ten']) ?></div></div><time><?= dateText(
    $event['thoi_gian'],
    true,
) ?></time></div><?php endforeach;
?></section><section class="panel"><div class="panel-top"><h3><?= icon(
    'box',
) ?>Cần bổ sung hàng</h3><a class="text-link" href="<?= e(pageUrl('products')) ?>">Xem kho →</a></div><?php
$low = array_filter($workspace['products'], fn($p) => (int) $p['so_luong_ton_kho'] <= 10);
foreach (array_slice($low, 0, 3) as $product): ?><div class="stock-row"><span><?= e(
    $product['ten_sp'],
) ?></span><span>Còn <?= (int) $product['so_luong_ton_kho'] ?></span></div><?php endforeach;
if (!$low): ?><p class="sub">Kho hàng đang đủ số lượng.</p><?php endif;
?></section></div>
