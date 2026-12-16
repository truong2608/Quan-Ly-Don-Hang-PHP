<?php
$query = requestText($_GET, 'q');
$rows = array_values(
    array_filter(
        $workspace[$page],
        fn($row) => $query === '' || mb_stripos(implode(' ', array_map('strval', $row)), $query) !== false,
    ),
);
$size = 7;
$current = max(1, min((int) ($_GET['p'] ?? 1), max(1, (int) ceil(count($rows) / $size))));
$customerPage = $page === 'customers';
$productPage = $page === 'products';
?>
<section class="workspace"><div class="workspace-head"><div class="workspace-title"><h2><?= $customerPage
    ? 'Danh bạ khách hàng'
    : ($productPage
        ? 'Danh mục sản phẩm'
        : 'Thành viên hệ thống') ?></h2><span class="number"><?= count(
    $workspace[$page],
) ?></span></div></div><form class="filters" method="get" action="index.php"><input type="hidden" name="page" value="<?= e(
    $page,
) ?>"><label class="search"><?= icon(
    'search',
) ?><span class="screen-reader">Tìm kiếm</span><input name="q" value="<?= e(
    $query,
) ?>" placeholder="Tìm kiếm…" aria-label="Tìm kiếm"></label><button class="btn primary" type="submit">Tìm kiếm</button><a class="btn" href="<?= e(
    pageUrl($page),
) ?>">Xóa lọc</a></form><div class="table-wrap"><table class="catalog-table"><thead><tr><?php foreach (
    $customerPage
        ? ['Khách hàng', 'Liên hệ', 'Địa chỉ', 'Lịch sử mua', 'Thao tác']
        : ($productPage
            ? ['Sản phẩm', 'Đơn giá', 'Tồn kho có thể bán', 'Mô tả', 'Thao tác']
            : ['Họ tên', 'Tên đăng nhập', 'Email', 'Vai trò', 'Thao tác'])
    as $column
): ?><th><?= e($column) ?></th><?php endforeach; ?></tr></thead><tbody><?php
foreach (array_slice($rows, ($current - 1) * $size, $size) as $row): ?><tr>
<?php if ($customerPage): ?><td data-label="Khách hàng"><div class="person"><span class="avatar"><?= e(
    initials($row['ho_ten']),
) ?></span><strong><?= e($row['ho_ten']) ?></strong></div></td><td data-label="Liên hệ"><?= e(
    $row['sdt'],
) ?><div class="person-sub"><?= e($row['email']) ?></div></td><td data-label="Địa chỉ" class="wrap-cell"><?= e(
    $row['dia_chi'],
) ?></td><td data-label="Lịch sử mua"><a class="text-link" href="<?= e(
    pageUrl('customer-history', ['id' => $row['id']]),
) ?>"><?= count(
    array_filter($workspace['orders'], fn($order) => (int) $order['khach_hang_id'] === (int) $row['id']),
) ?> đơn hàng →</a></td>
<?php elseif ($productPage): ?><td data-label="Sản phẩm"><strong><?= e(
    $row['ten_sp'],
) ?></strong><div class="person-sub">SP<?= str_pad(
    $row['id'],
    4,
    '0',
    STR_PAD_LEFT,
) ?></div></td><td data-label="Đơn giá" class="amount"><?= money($row['gia']) ?></td><td data-label="Tồn kho"><span class="badge <?= $row[
    'so_luong_ton_kho'
] <= 10
    ? 'pending'
    : 'completed' ?>"><?= (int) $row['so_luong_ton_kho'] ?> sản phẩm</span></td><td data-label="Mô tả" class="wrap-cell"><?= e(
     $row['mo_ta'],
 ) ?></td>
<?php else: ?><td data-label="Họ tên"><strong><?= e($row['ho_ten']) ?></strong></td><td data-label="Tên đăng nhập"><?= e(
    $row['ten_dang_nhap'],
) ?></td><td data-label="Email"><?= e($row['email']) ?></td><td data-label="Vai trò"><span class="badge <?= $row['vai_tro'] === 'admin'
    ? 'completed'
    : 'confirmed' ?>"><?= $row['vai_tro'] === 'admin'
    ? 'Quản trị viên'
    : 'Nhân viên' ?></span></td><?php endif; ?>
<td data-label="Thao tác"><div class="row-actions"><?php
if ($customerPage || isAdmin()): ?><a class="icon-btn" title="Chỉnh sửa" href="<?= e(
    pageUrl('entity-form', ['entity' => $page, 'id' => $row['id']]),
) ?>"><?= icon('edit') ?></a><?php endif;
if (isAdmin() && $page !== 'users'): ?><a class="icon-btn" title="Xóa" href="<?= e(
    pageUrl('confirm', [
        'action' => $customerPage ? 'delete_customer' : 'delete_product',
        'id' => $row['id'],
    ]),
) ?>"><?= icon('trash') ?></a><?php endif;
?></div></td></tr><?php endforeach;
if (!$rows): ?><tr><td colspan="5" class="empty">Không có thông tin phù hợp.</td></tr><?php endif;
?></tbody></table></div><?php renderPagination($page, count($rows), $current, $size, [
    'q' => $query,
]); ?></section>
<?php if (
    $productPage
): ?><p class="note">Tồn kho là số còn có thể bán. Tạo đơn sẽ giữ hàng; sửa đơn điều chỉnh tồn; hủy hoặc xóa đơn chờ sẽ hoàn kho.</p><?php endif; ?>
