<?php
$form = $values ?: $record ?? [];
$action = ['customers' => 'save_customer', 'products' => 'save_product', 'users' => 'save_user'][$entity];
$fields = match ($entity) {
    'customers' => [
        ['ho_ten', 'Họ và tên', 'text', true, 100],
        ['sdt', 'Số điện thoại', 'tel', true, 20],
        ['email', 'Email', 'email', false, 150],
        ['dia_chi', 'Địa chỉ', 'text', true, 500],
    ],
    'products' => [
        ['ten_sp', 'Tên sản phẩm', 'text', true, 200],
        ['gia', 'Đơn giá (VND)', 'number', true, 15],
        ['so_luong_ton_kho', 'Tồn kho có thể bán', 'number', true, 10],
        ['mo_ta', 'Mô tả', 'text', false, 2000],
    ],
    default => [
        ['ho_ten', 'Họ và tên', 'text', true, 100],
        ['ten_dang_nhap', 'Tên đăng nhập', 'text', true, 50],
        ['email', 'Email', 'email', true, 150],
    ],
};
?>
<section class="workspace form-page"><div class="workspace-head"><h2><?= $id
    ? 'Chỉnh sửa thông tin'
    : 'Thêm thông tin mới' ?></h2><a class="btn" href="<?= e(
    pageUrl($entity),
) ?>">Quay lại</a></div><form class="page-form" method="post" action="<?= e(
    pageUrl('entity-form', ['entity' => $entity] + ($id ? ['id' => $id] : [])),
) ?>"><?= csrfField() ?><input type="hidden" name="action" value="<?= e(
    $action,
) ?>"><input type="hidden" name="id" value="<?= $id ?>"><div class="form-grid"><?php
foreach (
    $fields
    as [$name, $label, $type, $required, $max]
): ?><div class="form-field"><label for="field-<?= e($name) ?>"><?=
e($label) . ($required ? ' *' : '')
?></label><input id="field-<?= e($name) ?>" name="<?= e($name) ?>" type="<?= e($type) ?>" value="<?= e(
    $form[$name] ?? ($name === 'so_luong_ton_kho' ? 0 : ''),
) ?>" <?= $required ? 'required' : '' ?> maxlength="<?= $max ?>" <?= $type === 'number'
    ? 'min="' . ($name === 'gia' ? 1 : 0) . '" max="1000000000" step="1"'
    : '' ?>></div><?php endforeach;
if (
    $entity === 'users'
): ?><div class="form-field"><label for="role">Vai trò *</label><select name="vai_tro" id="role"><option value="staff" <?= ($form[
    'vai_tro'
] ??
    'staff') ===
'staff'
    ? 'selected'
    : '' ?>>Nhân viên</option><option value="admin" <?= ($form['vai_tro'] ?? '') === 'admin'
    ? 'selected'
    : '' ?>>Quản trị viên</option></select></div><div class="form-field span2"><label for="new-password"><?= $id
    ? 'Mật khẩu mới (để trống nếu giữ nguyên)'
    : 'Mật khẩu *' ?></label><input type="password" name="password" id="new-password" minlength="8" maxlength="72" autocomplete="new-password" <?= $id
    ? ''
    : 'required' ?>><small class="form-help">Mật khẩu từ 8 đến 72 ký tự.</small></div><?php endif;
?></div><div class="form-actions"><button class="btn primary" type="submit"><?= icon(
    'check',
) ?>Lưu thông tin</button></div></form></section>
