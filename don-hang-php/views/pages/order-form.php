<?php
$form = $values ?: $record ?? [];
$quantities = $form['quantities'] ?? [];
$oldItems = array_column($record['items'] ?? [], null, 'sp_id');
if (!$values && $record) {
    $quantities = array_column($record['items'], 'so_luong', 'sp_id');
}
$formTotal = 0;
$formUrl = pageUrl('order-form', $id ? ['id' => $id] : []);
?>
<section class="workspace form-page">
    <div class="workspace-head">
        <div>
            <h2><?= $record ? 'Chỉnh sửa #' . orderCode($record['id']) : 'Tạo đơn hàng mới' ?></h2>
            <p class="workspace-sub">Nhập số lượng lớn hơn 0 cho các sản phẩm muốn đặt.</p>
        </div>
        <a class="btn" href="<?= e(pageUrl('orders')) ?>">Quay lại</a>
    </div>
    <form method="post" action="<?= e($formUrl) ?>" class="page-form">
        <?= csrfField() ?>
        <input type="hidden" name="id" value="<?= (int) $id ?>">
        <div class="form-grid">
            <div class="form-field span2">
                <label for="customer">Khách hàng *</label>
                <select id="customer" name="khach_hang_id" required>
                    <option value="">Chọn khách hàng</option>
                    <?php foreach ($workspace['customers'] as $customer): ?>
                        <option value="<?= (int) $customer['id'] ?>"
                            <?= (int) ($form['khach_hang_id'] ?? 0) === (int) $customer['id'] ? 'selected' : '' ?>>
                            <?= e($customer['ho_ten'] . ' · ' . $customer['sdt']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <small class="form-help">Chưa có khách? <a href="<?= e(pageUrl('entity-form', ['entity' => 'customers'])) ?>">Thêm khách hàng trước.</a></small>
            </div>
            <div class="form-field span2">
                <label for="address">Địa chỉ giao hàng</label>
                <input id="address" name="dia_chi_giao_hang" maxlength="500" value="<?= e($form['dia_chi_giao_hang'] ?? '') ?>">
                <small class="form-help">Để trống để sử dụng địa chỉ của khách hàng đã chọn.</small>
            </div>
            <div class="form-field span2">
                <label for="note">Ghi chú</label>
                <textarea id="note" name="ghi_chu" maxlength="1000" rows="2"><?= e($form['ghi_chu'] ?? '') ?></textarea>
            </div>
        </div>

        <h3 class="section-label">Chọn sản phẩm và số lượng</h3>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr><th>Sản phẩm</th><th>Đơn giá</th><th>Có thể đặt</th><th>Số lượng đặt</th><th>Thành tiền</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($workspace['products'] as $product): ?>
                        <?php
                        $pid = (int) $product['id'];
                        $quantity = max(0, min(9999, (int) ($quantities[$pid] ?? 0)));
                        $oldItem = $oldItems[$pid] ?? [];
                        $price = (int) ($oldItem['don_gia'] ?? $product['gia']);
                        $available = (int) $product['so_luong_ton_kho'] + (int) ($oldItem['so_luong'] ?? 0);
                        $lineTotal = $price * $quantity;
                        $formTotal += $lineTotal;
                        ?>
                        <tr>
                            <td><label for="qty-<?= $pid ?>"><strong><?= e($product['ten_sp']) ?></strong></label></td>
                            <td><?= money($price) ?></td>
                            <td><?= $available ?></td>
                            <td><input class="quantity-input" id="qty-<?= $pid ?>" name="quantities[<?= $pid ?>]"
                                type="number" min="0" max="9999" step="1" value="<?= $quantity ?>"
                                aria-label="Số lượng <?= e($product['ten_sp']) ?>"></td>
                            <td><?= money($lineTotal) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <div class="order-total">
            <span>Tổng thanh toán <?= $preview ? 'đã tính lại' : 'tạm tính' ?></span>
            <strong id="order-total"><?= money($formTotal) ?></strong>
        </div>
        <p class="form-help">Bấm “Tính lại tổng tiền” sau khi đổi số lượng. Khi lưu, PHP kiểm tra tồn kho và tính lại số tiền trong cùng giao dịch.</p>
        <div class="form-actions">
            <button class="btn" type="submit" name="action" value="preview_order">Tính lại tổng tiền</button>
            <button class="btn primary" type="submit" name="action" value="save_order"><?= icon('check') ?>Lưu đơn hàng</button>
        </div>
    </form>
</section>
