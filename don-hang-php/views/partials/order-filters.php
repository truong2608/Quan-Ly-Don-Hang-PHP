<form class="filters order-filters" method="get" action="index.php">
    <input type="hidden" name="page" value="<?= e($page) ?>">
    <?php if ($page === 'orders'): ?>
        <input type="hidden" name="status" value="<?= e($filters['status']) ?>">
        <input type="hidden" name="mode" value="<?= e($mode) ?>">
        <label class="search">
            <?= icon('search') ?>
            <span class="screen-reader">Tìm đơn hàng</span>
            <input name="q" aria-label="Tìm đơn hàng"
                placeholder="Tìm mã đơn, tên khách hàng, số điện thoại…" value="<?= e($filters['q']) ?>">
        </label>
    <?php endif; ?>

    <label class="date-filter">
        <span>Từ ngày</span>
        <input class="filter-date" type="date" name="from" value="<?= e($filters['from']) ?>">
    </label>
    <label class="date-filter">
        <span>Đến ngày</span>
        <input class="filter-date" type="date" name="to" value="<?= e($filters['to']) ?>">
    </label>

    <?php if ($page === 'orders'): ?>
        <label class="sort-filter">
            <span>Sắp xếp</span>
            <select class="filter-select" name="sort" aria-label="Sắp xếp">
                <?php foreach (['newest' => 'Mới nhất trước', 'oldest' => 'Cũ nhất trước', 'value' => 'Giá trị cao nhất'] as $key => $text): ?>
                    <option value="<?= e($key) ?>" <?= $filters['sort'] === $key ? 'selected' : '' ?>><?= e($text) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
    <?php endif; ?>

    <button class="btn primary" type="submit">Áp dụng</button>
    <a class="btn" href="<?= e(pageUrl($page)) ?>">Xóa lọc</a>
</form>
