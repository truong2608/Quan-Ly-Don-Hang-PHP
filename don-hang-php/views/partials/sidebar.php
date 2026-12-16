<?php $navigation = [
    'overview' => ['Tổng quan', 'home'],
    'orders' => ['Đơn hàng', 'box'],
    'customers' => ['Khách hàng', 'users'],
    'products' => ['Sản phẩm', 'grid'],
    'reports' => ['Báo cáo & thống kê', 'chart'],
    'users' => ['Người dùng', 'users'],
]; ?>
<?php
$activePage = match ($page) {
    'order-form', 'order-detail', 'invoice' => 'orders',
    'customer-history' => 'customers',
    'entity-form' => $entity ?? 'customers',
    default => $page,
};
?>
<aside class="sidebar">
    <a class="brand" href="<?= e(pageUrl('overview')) ?>"><span class="brandmark"><?= icon(
    'box',
) ?></span><span class="brand-name">Quản lí<br>đơn hàng</span></a>
    <div class="nav-label">QUẢN LÝ CỬA HÀNG</div>
    <nav><?php foreach ($navigation as $target => [$label, $symbol]):
        if ($target === 'users' && !isAdmin()) {
            continue;
        } ?>
        <a class="nav-item <?= $activePage === $target ? 'active' : '' ?>" href="<?= e(pageUrl($target)) ?>" <?= $activePage === $target ? 'aria-current="page"' : '' ?>><?=
icon($symbol) . e($label) ?><?php if ($target === 'orders'): ?><span class="count"><?= count(
    array_filter($workspace['orders'], fn($o) => $o['trang_thai'] === 'pending'),
) ?></span><?php endif;
?></a>
    <?php
    endforeach; ?></nav>
    <div class="side-bottom"><div class="profile"><span class="avatar"><?= e(
    initials($_SESSION['user']['ho_ten']),
) ?></span><div><div class="profile-name"><?= e(
    $_SESSION['user']['ho_ten'],
) ?></div><div class="profile-role"><?= isAdmin()
    ? 'Quản trị viên'
    : 'Nhân viên' ?></div></div><form method="post" action="index.php"><?= csrfField() ?><input type="hidden" name="action" value="logout"><button class="icon-btn" title="Đăng xuất"><?= icon(
    'logout',
) ?></button></form></div></div>
</aside>
