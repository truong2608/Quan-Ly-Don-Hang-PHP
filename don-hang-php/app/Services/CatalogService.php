<?php
declare(strict_types=1);

function saveCustomer(PDO $db, array $data): array
{
    $id = empty($data['id']) ? 0 : inputInteger($data['id']);
    $name = inputString($data, 'ho_ten', 100);
    $phone = inputString($data, 'sdt', 20);
    $email = inputString($data, 'email', 150, false);
    $address = inputString($data, 'dia_chi');
    if (!preg_match('/^[0-9+() .-]{9,20}$/', $phone)) {
        validationError('Số điện thoại không hợp lệ.');
    }
    if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        validationError('Email không hợp lệ.');
    }
    if ($id) {
        executeQuery($db, 'UPDATE khach_hang SET ho_ten=?,sdt=?,email=?,dia_chi=? WHERE id=?', [
            $name,
            $phone,
            $email,
            $address,
            $id,
        ]);
    } else {
        executeQuery($db, 'INSERT INTO khach_hang (ho_ten,sdt,email,dia_chi) VALUES (?,?,?,?)', [
            $name,
            $phone,
            $email,
            $address,
        ]);
    }
    return ['ok' => true];
}

function saveProduct(PDO $db, array $data): array
{
    requireAdmin();
    $id = empty($data['id']) ? 0 : inputInteger($data['id']);
    $name = inputString($data, 'ten_sp', 200);
    $price = inputInteger($data['gia'] ?? 0);
    $stock = inputInteger($data['so_luong_ton_kho'] ?? 0, 0);
    $desc = inputString($data, 'mo_ta', 2000, false);
    if ($id) {
        executeQuery($db, 'UPDATE san_pham SET ten_sp=?,gia=?,so_luong_ton_kho=?,mo_ta=? WHERE id=?', [
            $name,
            $price,
            $stock,
            $desc,
            $id,
        ]);
    } else {
        executeQuery($db, 'INSERT INTO san_pham (ten_sp,gia,so_luong_ton_kho,mo_ta) VALUES (?,?,?,?)', [
            $name,
            $price,
            $stock,
            $desc,
        ]);
    }
    return ['ok' => true];
}

function deleteCatalogRecord(PDO $db, array $data, string $action): array
{
    requireAdmin();
    $table = $action === 'delete_customer' ? 'khach_hang' : 'san_pham';
    executeQuery($db, "DELETE FROM $table WHERE id=?", [inputInteger($data['id'] ?? 0)]);
    return ['ok' => true];
}

// Thông tin người dùng

function saveUser(PDO $db, array $data): array
{
    requireAdmin();
    $userId = empty($data['id']) ? 0 : inputInteger($data['id']);
    $fullName = inputString($data, 'ho_ten', 100);
    $username = inputString($data, 'ten_dang_nhap', 50);
    $email = inputString($data, 'email', 150);
    $role = inputString($data, 'vai_tro', 10);
    $password = (string) ($data['password'] ?? '');
    if (
        !preg_match('/^[a-zA-Z0-9_.-]{3,50}$/', $username) ||
        !filter_var($email, FILTER_VALIDATE_EMAIL) ||
        !in_array($role, ['admin', 'staff'], true)
    ) {
        validationError('Tên đăng nhập, email hoặc vai trò không hợp lệ.');
    }
    if (($password !== '' || !$userId) && (strlen($password) < 8 || strlen($password) > 72)) {
        validationError('Mật khẩu cần từ 8 đến 72 ký tự.');
    }
    if ($userId === $_SESSION['user']['id'] && $role !== 'admin') {
        validationError('Không được tự hạ quyền tài khoản đang đăng nhập.');
    }
    if ($userId) {
        executeQuery($db, 'UPDATE nguoi_dung SET ho_ten=?,ten_dang_nhap=?,email=?,vai_tro=? WHERE id=?', [
            $fullName,
            $username,
            $email,
            $role,
            $userId,
        ]);
        if ($password !== '') {
            executeQuery($db, 'UPDATE nguoi_dung SET mat_khau=?,auth_version=auth_version+1,reset_token_hash=NULL,reset_expires_at=NULL WHERE id=?', [
                password_hash($password, PASSWORD_DEFAULT),
                $userId,
            ]);
        }
    } else {
        executeQuery(
            $db,
            'INSERT INTO nguoi_dung (ho_ten,ten_dang_nhap,email,vai_tro,mat_khau) VALUES (?,?,?,?,?)',
            [$fullName, $username, $email, $role, password_hash($password, PASSWORD_DEFAULT)],
        );
    }
    return ['ok' => true];
}
