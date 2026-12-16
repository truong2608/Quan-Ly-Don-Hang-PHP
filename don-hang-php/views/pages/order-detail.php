<?php $order = $record; ?>
<section class="workspace detail-page <?= $page === 'invoice' ? 'invoice-sheet' : '' ?>">
<header class="workspace-head"><div><div class="eyebrow">QUẢN LÍ ĐƠN HÀNG · PHIẾU ĐƠN HÀNG</div><h2>#<?= orderCode(
    $order['id'],
) ?></h2><p class="workspace-sub">Đặt lúc <?= dateText(
    $order['ngay_dat_hang'],
    true,
) ?></p></div><?= statusBadge($order['trang_thai']) ?></header>
<div class="page-form"><div class="order-progress print-hide"><?php
$steps = ['pending', 'confirmed', 'shipping', 'completed'];
$stepIndex = array_search($order['trang_thai'], $steps, true);
foreach ($steps as $i => $step): ?><div class="progress-step <?= $stepIndex !== false && $i <= $stepIndex
    ? 'done'
    : '' ?> <?= $i === $stepIndex ? 'current' : '' ?>"><span class="progress-circle"><?= $i +
    1 ?></span><span><?= e(statusLabels()[$step]) ?></span></div><?php endforeach;
?></div>
<?php if (
    $order['trang_thai'] === 'cancelled'
): ?><p class="note">Đơn đã hủy; số lượng sản phẩm đã được hoàn kho.</p><?php endif; ?>
<div class="detail-meta"><div><label>KHÁCH HÀNG</label><p><strong><?= e(
    $order['khach_hang_ten'],
) ?></strong><br><?= e($order['sdt']) ?><br><?= e(
    $order['email'],
) ?></p></div><div><label>ĐỊA CHỈ GIAO HÀNG</label><p><?= e(
    $order['dia_chi_giao_hang'],
) ?></p></div><div><label>NHÂN VIÊN TẠO ĐƠN</label><p><?= e(
    $order['nguoi_tao'],
) ?></p></div><div><label>GHI CHÚ</label><p><?= e($order['ghi_chu'] ?: 'Không có ghi chú.') ?></p></div></div>
<div class="table-wrap detail-items"><table><thead><tr><th>Sản phẩm</th><th>SL</th><th>Đơn giá</th><th>Thành tiền</th></tr></thead><tbody><?php foreach (
    $order['items']
    as $item
): ?><tr><td><?= e($item['ten_sp_luc_dat']) ?></td><td><?= (int) $item['so_luong'] ?></td><td><?= money(
    $item['don_gia'],
) ?></td><td class="amount"><?= money(
    $item['tong_tien'],
) ?></td></tr><?php endforeach; ?></tbody></table></div><div class="order-total"><span>Tổng thanh toán</span><strong><?= money(
    $order['tong_tien_don_hang'],
) ?></strong></div>
<?php if (
    $page === 'invoice'
): ?><div class="note no-print">Nhấn <strong>Ctrl + P</strong> để in hoặc lưu PDF. <a href="<?= e(
    pageUrl('order-detail', ['id' => $order['id']]),
) ?>">Quay lại chi tiết</a></div>
<?php else: ?><div class="form-actions"><a class="btn" href="<?= e(
    pageUrl('orders'),
) ?>">Quay lại</a><a class="btn" href="<?= e(pageUrl('invoice', ['id' => $order['id']])) ?>"><?= icon(
    'print',
) ?>Phiếu để in</a><?php
if ($order['trang_thai'] === 'pending'): ?><a class="btn" href="<?= e(
    pageUrl('order-form', ['id' => $order['id']]),
) ?>"><?= icon('edit') ?>Chỉnh sửa</a><?php endif;
if (in_array($order['trang_thai'], ['pending', 'confirmed'], true)): ?><a class="btn danger" href="<?= e(
    pageUrl('confirm', ['action' => 'status', 'status' => 'cancelled', 'id' => $order['id']]),
) ?>">Hủy đơn</a><?php endif;
if (isset(nextStatuses()[$order['trang_thai']])):
    $next = nextStatuses()[$order['trang_thai']]; ?><a class="btn primary" href="<?= e(
    pageUrl('confirm', ['action' => 'status', 'status' => $next, 'id' => $order['id']]),
) ?>"><?=
icon('check') . e(['confirmed' => 'Xác nhận đơn', 'shipping' => 'Bắt đầu giao hàng', 'completed' => 'Hoàn tất đơn'][$next])
?></a><?php
endif;
?></div><h3 class="section-label">Lịch sử xử lý đơn</h3><div class="timeline"><?php foreach (
    $order['history']
    as $event
): ?><div class="timeline-item"><strong><?= e(statusLabels()[$event['trang_thai']]) ?></strong><p><?= e(
    $event['noi_dung'],
) ?></p><time><?= dateText($event['thoi_gian'], true) ?> · <?= e(
     $event['ho_ten'],
 ) ?></time></div><?php endforeach; ?></div><?php endif; ?></div></section>
