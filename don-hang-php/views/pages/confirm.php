<?php
$action = requestText($_GET, 'action');
$status = requestText($_GET, 'status');
$allowedActions = ['status', 'delete_order', 'delete_customer', 'delete_product'];
$target = null;
$description = '';
$valid = in_array($action, $allowedActions, true);
if ($valid) {
    $collection = match ($action) {
        'delete_customer' => 'customers',
        'delete_product' => 'products',
        default => 'orders',
    };
    $target = findRecord($workspace[$collection], $id);
    $valid = $target !== null && ($action === 'status' || isAdmin());
    if ($action === 'status') {
        $valid = $valid && isset(statusLabels()[$status]);
    }
    if ($valid) {
        $description = match ($action) {
            'delete_customer' => 'Xóa khách hàng ' .
                $target['ho_ten'] .
                '? Chỉ xóa được khi chưa có đơn liên kết.',
            'delete_product' => 'Xóa sản phẩm ' .
                $target['ten_sp'] .
                '? Chỉ xóa được khi chưa dùng trong đơn hàng.',
            'delete_order' => 'Xóa đơn #' .
                orderCode($id) .
                ' và lịch sử của đơn? Đơn đang chờ sẽ được hoàn kho.',
            default => 'Chuyển đơn #' . orderCode($id) . ' sang “' . statusLabels()[$status] . '”?',
        };
    }
}
?>
<section class="workspace form-page"><div class="workspace-head"><h2>Kiểm tra trước khi tiếp tục</h2></div><div class="page-form"><?php if (
    !$valid
): ?><p class="form-error server-error">Không tìm thấy thông tin hoặc bạn không có quyền thực hiện thao tác này.</p><a class="btn" href="<?= e(
    pageUrl('orders'),
) ?>">Quay lại</a><?php else: ?><p class="confirmation-text"><?= e(
    $description,
) ?></p><form method="post" action="<?= e(
    pageUrl('confirm', ['action' => $action, 'status' => $status, 'id' => $id]),
) ?>"><?= csrfField() ?><input type="hidden" name="action" value="<?= e(
    $action,
) ?>"><input type="hidden" name="id" value="<?= $id ?>"><?php
if ($action === 'status'): ?><input type="hidden" name="status" value="<?= e($status) ?>"><?php endif;
if (
    $action === 'status' &&
    $status === 'cancelled'
): ?><div class="form-field"><label for="reason">Lý do hủy *</label><textarea id="reason" name="reason" required maxlength="500" rows="3"><?= e(
    $values['reason'] ?? '',
) ?></textarea><small class="form-help">Hủy đơn sẽ hoàn số lượng đã giữ về kho. Đơn đã hủy không thể mở lại.</small></div><?php endif;
?><div class="form-actions"><a class="btn" href="<?= e(
    pageUrl(
        in_array($action, ['status', 'delete_order'], true)
            ? 'order-detail'
            : ($action === 'delete_customer'
                ? 'customers'
                : 'products'),
        in_array($action, ['status', 'delete_order'], true) ? ['id' => $id] : [],
    ),
) ?>">Quay lại</a><button class="btn <?= $action === 'status' && $status !== 'cancelled'
    ? 'primary'
    : 'danger' ?>" type="submit">Xác nhận</button></div></form><?php endif; ?></div></section>
