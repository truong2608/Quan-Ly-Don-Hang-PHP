<?php
$titles = [
    'overview' => 'Tổng quan',
    'orders' => 'Đơn hàng',
    'order-form' => 'Tạo / sửa đơn hàng',
    'order-detail' => 'Chi tiết đơn hàng',
    'customers' => 'Khách hàng',
    'products' => 'Sản phẩm',
    'users' => 'Người dùng',
    'entity-form' => 'Thông tin danh mục',
    'customer-history' => 'Lịch sử mua hàng',
    'reports' => 'Báo cáo & thống kê',
    'confirm' => 'Xác nhận thao tác',
    'invoice' => 'Phiếu đơn hàng',
    'login' => 'Đăng nhập',
    'register' => 'Đăng ký',
    'forgot-password' => 'Quên mật khẩu',
    'reset-password' => 'Đặt lại mật khẩu',
    'guide' => 'Hướng dẫn sử dụng',
    'error' => 'Thông báo',
];
$title = $titles[$page] ?? 'Quản lí đơn hàng';
$showPageIntro = !in_array($page, ['overview', 'orders', 'customers', 'products', 'reports', 'users'], true);
?>
<!doctype html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#8c674d">
    <title><?= e($title) ?> · Quản lí đơn hàng</title>
    <link rel="icon" type="image/svg+xml" href="assets/favicon.svg?v=11">
    <link rel="stylesheet" href="assets/css/main.css?v=12">
    <link rel="stylesheet" href="assets/css/pages.css?v=12">
</head>
<body class="page-<?= e($page) ?> <?= $page === 'invoice' ? 'invoice-page' : '' ?>">
<?php if (in_array($page, ['login', 'register', 'forgot-password', 'reset-password'], true)): ?>
    <?php require __DIR__ . '/pages/auth.php'; ?>
<?php elseif ($page === 'invoice'): ?>
    <?php require __DIR__ . '/pages/order-detail.php'; ?>
<?php elseif (empty($_SESSION['user'])): ?>
    <main class="standalone-error"><h1>Quản lí đơn hàng</h1><p><?= e(
        $error,
    ) ?></p><a class="btn" href="index.php">Thử lại</a></main>
<?php else: ?>
    <?php require __DIR__ . '/partials/sidebar.php'; ?>
    <main class="main">
        <header class="topbar">
            <div class="breadcrumb"><details class="mobile-navigation"><summary>☰ Menu</summary><nav><?php
            foreach (
                [
                    'overview' => 'Tổng quan',
                    'orders' => 'Đơn hàng',
                    'customers' => 'Khách hàng',
                    'products' => 'Sản phẩm',
                    'reports' => 'Báo cáo',
                ]
                as $target => $label
            ): ?><a href="<?= e(pageUrl($target)) ?>" <?= $activePage === $target ? 'aria-current="page"' : '' ?>><?= e($label) ?></a><?php endforeach;
            if (isAdmin()): ?><a href="<?= e(pageUrl('users')) ?>">Người dùng</a><?php endif;
            ?></nav></details><?= icon('home') ?><span class="workspace-crumb">Không gian quản lý</span><?= icon('chevron') ?><strong><?= e(
    $title,
) ?></strong></div>
            <div class="top-right"><span class="date-chip"><?=
            icon('calendar') . date('d/m/Y')
            ?></span><a class="icon-btn" href="<?= e(
    pageUrl($page, isset($id) && $id ? ['id' => $id] : []),
) ?>" title="Tải lại trang"><?= icon('refresh') ?></a></div>
        </header>
        <div class="content">
            <div class="heading"><div><?php if ($showPageIntro): ?><div class="eyebrow">MỌI THỨ TRONG TẦM TAY</div><?php endif; ?><h1><?= e(
                $title,
            ) ?></h1><?php if ($showPageIntro): ?><p class="sub">Theo dõi từng đơn hàng. Chăm chút từng trải nghiệm.</p><?php endif; ?></div><div class="actions">
                <?php if (in_array($page, ['orders', 'reports'], true)): ?><a class="btn" href="<?= e(
    pageUrl('export', $page === 'reports' ? array_merge($filters, ['status' => 'all', 'q' => '']) : $filters),
) ?>"><?= icon('download') ?>Xuất CSV</a><?php endif; ?>
                <?php if (in_array($page, ['overview', 'orders'], true)): ?><a class="btn primary" href="<?= e(
    pageUrl('order-form'),
) ?>"><?= icon('plus') ?>Tạo đơn hàng</a><?php endif; ?>
                <?php if (
                    in_array($page, ['customers', 'products', 'users'], true) &&
                    ($page === 'customers' || isAdmin())
                ): ?><a class="btn primary" href="<?= e(
    pageUrl('entity-form', ['entity' => $page]),
) ?>"><?= icon('plus') ?>Thêm mới</a><?php endif; ?>
            </div></div>
            <?php if ($flash): ?><p class="notice success" role="status"><?= e($flash) ?></p><?php endif; ?>
            <?php if ($error): ?><p class="form-error server-error" role="alert"><?= e(
    $error,
) ?></p><?php endif; ?>
            <?php
            $templates = [
                'overview' => 'overview',
                'orders' => 'orders',
                'order-form' => 'order-form',
                'order-detail' => 'order-detail',
                'customers' => 'catalog',
                'products' => 'catalog',
                'users' => 'catalog',
                'entity-form' => 'entity-form',
                'customer-history' => 'customer-history',
                'reports' => 'reports',
                'confirm' => 'confirm',
                'guide' => 'guide',
                'error' => 'error',
            ];
            require __DIR__ . '/pages/' . ($templates[$page] ?? 'error') . '.php';
            ?>
            <footer class="footer"><span>© <?= date(
                'Y',
            ) ?> Quản lí đơn hàng</span></footer>
        </div>
    </main>
<?php endif; ?>
</body>
</html>
