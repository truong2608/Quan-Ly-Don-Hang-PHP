<?php $rows = array_values(
    array_filter($workspace['orders'], fn($order) => (int) $order['khach_hang_id'] === (int) $record['id']),
);
$spent = array_sum(
    array_map(
        fn($order) => $order['trang_thai'] === 'completed' ? (int) $order['tong_tien_don_hang'] : 0,
        $rows,
    ),
);
?>
<section class="workspace"><div class="workspace-head"><div><h2><?= e(
    $record['ho_ten'],
) ?></h2><p class="workspace-sub"><?= e(
    $record['sdt'] . ' · ' . $record['email'],
) ?></p></div><a class="btn" href="<?= e(
    pageUrl('customers'),
) ?>">Quay lại</a></div><div class="page-form"><div class="order-total"><span>Tổng tiền đơn đã hoàn tất</span><strong><?= money(
    $spent,
) ?></strong></div></div><div class="table-wrap"><table><thead><tr><th>Mã đơn</th><th>Ngày đặt</th><th>Tổng tiền</th><th>Trạng thái</th></tr></thead><tbody><?php
foreach ($rows as $order): ?><tr><td><a class="order-code" href="<?= e(
    pageUrl('order-detail', ['id' => $order['id']]),
) ?>">#<?= orderCode($order['id']) ?></a></td><td><?= dateText($order['ngay_dat_hang']) ?></td><td><?= money(
    $order['tong_tien_don_hang'],
) ?></td><td><?= statusBadge($order['trang_thai']) ?></td></tr><?php endforeach;
if (!$rows): ?><tr><td colspan="4" class="empty">Khách hàng chưa có đơn.</td></tr><?php endif;
?></tbody></table></div></section>
