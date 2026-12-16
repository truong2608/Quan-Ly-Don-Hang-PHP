<?php
declare(strict_types=1);

function requireAdmin(): void
{
    if (($_SESSION['user']['vai_tro'] ?? '') !== 'admin') {
        throw new HttpException('Chức năng này dành cho quản trị viên.', 403);
    }
}

function requireUser(PDO $db): array
{
    if (empty($_SESSION['user'])) {
        throw new HttpException('Vui lòng đăng nhập.', 401);
    }
    // Đọc lại quyền để thay đổi vai trò có hiệu lực ngay.
    $user = executeQuery($db, 'SELECT id,ten_dang_nhap,ho_ten,email,vai_tro,auth_version FROM nguoi_dung WHERE id=?', [
        $_SESSION['user']['id'],
    ])->fetch();
    if (!$user) {
        throw new HttpException('Tài khoản không còn tồn tại.', 401);
    }
    if ((int) ($_SESSION['user']['auth_version'] ?? 1) !== (int) $user['auth_version']) {
        unset($_SESSION['user']);
        throw new HttpException('Mật khẩu đã thay đổi. Vui lòng đăng nhập lại.', 401);
    }
    $_SESSION['user'] = $user;
    return $user;
}

function bootstrapWorkspace(PDO $db, array $data): array
{
    if (empty($_SESSION['user'])) {
        return ['user' => null, 'csrf' => $_SESSION['csrf']];
    }
    $freshUser = executeQuery(
        $db,
        'SELECT id,ten_dang_nhap,ho_ten,email,vai_tro,auth_version FROM nguoi_dung WHERE id=?',
        [$_SESSION['user']['id']],
    )->fetch();
    if (!$freshUser) {
        unset($_SESSION['user']);
        return ['user' => null, 'csrf' => $_SESSION['csrf']];
    }
    $_SESSION['user'] = $freshUser;
    return loadWorkspace($db);
}

function loginUser(PDO $db, array $data): array
{
    if (($_SESSION['login_blocked_until'] ?? 0) > time()) {
        throw new HttpException('Bạn thử đăng nhập quá nhiều lần. Vui lòng chờ 60 giây.', 429);
    }
    $user = executeQuery($db, 'SELECT * FROM nguoi_dung WHERE ten_dang_nhap=?', [
        inputString($data, 'username', 50),
    ])->fetch();
    if (!$user || !password_verify((string) ($data['password'] ?? ''), $user['mat_khau'])) {
        $_SESSION['login_attempts'] = ($_SESSION['login_attempts'] ?? 0) + 1;
        if ($_SESSION['login_attempts'] >= 5) {
            $_SESSION['login_blocked_until'] = time() + 60;
            $_SESSION['login_attempts'] = 0;
        }
        throw new HttpException('Tên đăng nhập hoặc mật khẩu không đúng.', 401);
    }
    unset($user['mat_khau'], $user['reset_token_hash'], $user['reset_expires_at']);
    session_regenerate_id(true);
    $_SESSION['user'] = $user;
    $_SESSION['login_attempts'] = 0;
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return loadWorkspace($db);
}

function logoutUser(PDO $db, array $data): array
{
    $_SESSION = [];
    session_destroy();
    return ['ok' => true];
}

// Đăng ký và khôi phục tài khoản

function confirmedPassword(array $input): string
{
    $password = $input['password'] ?? '';
    $confirmation = $input['password_confirmation'] ?? '';
    if (!is_string($password) || !is_string($confirmation) || strlen($password) < 8 || strlen($password) > 72 || str_contains($password, "\0")) {
        validationError('Mật khẩu cần từ 8 đến 72 ký tự và không chứa ký tự rỗng.');
    }
    if (!hash_equals($password, $confirmation)) validationError('Mật khẩu xác nhận chưa khớp.');
    return $password;
}

function registerAccount(PDO $db, array $input): void
{
    $name = inputString($input, 'ho_ten', 100);
    $username = inputString($input, 'username', 50);
    $email = mb_strtolower(inputString($input, 'email', 150));
    if (!preg_match('/^[a-zA-Z0-9_.-]{3,50}$/', $username)) validationError('Tên đăng nhập cần từ 3 đến 50 ký tự, chỉ gồm chữ, số, dấu chấm, gạch dưới hoặc gạch ngang.');
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) validationError('Địa chỉ email không hợp lệ.');
    $password = confirmedPassword($input);
    if (executeQuery($db, 'SELECT id FROM nguoi_dung WHERE ten_dang_nhap=? OR email=? LIMIT 1', [$username, $email])->fetch()) {
        validationError('Tên đăng nhập hoặc email đã được sử dụng.');
    }
    // Vai trò luôn được quyết định tại máy chủ, không nhận vai_tro từ form.
    executeQuery($db, 'INSERT INTO nguoi_dung (ho_ten,ten_dang_nhap,email,mat_khau,vai_tro) VALUES (?,?,?,?,?)', [$name, $username, $email, password_hash($password, PASSWORD_DEFAULT), 'staff']);
}

function recoveryConfiguration(): array
{
    return require dirname(__DIR__, 2) . '/config/auth.php';
}

function writeRecoveryMail(string $email, string $name, string $link, string $expires): void
{
    $directory = recoveryConfiguration()['mailbox_directory'];
    if (!is_dir($directory) && !mkdir($directory, 0700, true) && !is_dir($directory)) throw new RuntimeException('Cannot create local mailbox.');
    $filename = $directory . '/' . date('Ymd-His') . '-' . bin2hex(random_bytes(6)) . '.txt';
    $message = "HỘP THƯ THỬ NGHIỆM — QUẢN LÍ ĐƠN HÀNG\nKhông gửi email ra Internet.\n\nĐến: $email\nTiêu đề: Đặt lại mật khẩu Quản lí đơn hàng\n\nXin chào $name,\n\nMở liên kết sau để đặt mật khẩu mới:\n$link\n\nLiên kết hết hạn lúc $expires (giờ Việt Nam), chỉ dùng một lần.\nNếu bạn không yêu cầu, hãy bỏ qua thư này.\n";
    if (file_put_contents($filename, $message, LOCK_EX) === false) throw new RuntimeException('Cannot write local recovery mail.');
}

function requestPasswordReset(PDO $db, array $input): void
{
    $started = microtime(true);
    $email = mb_strtolower(inputString($input, 'email', 150));
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) validationError('Địa chỉ email không hợp lệ.');
    try {
        if (time() - (int) ($_SESSION['last_reset_request'] ?? 0) < 60) return;
        $_SESSION['last_reset_request'] = time();
        $user = executeQuery($db, 'SELECT id,ho_ten,email,reset_expires_at FROM nguoi_dung WHERE email=? LIMIT 1', [$email])->fetch();
        $token = bin2hex(random_bytes(32));
        if (!$user) return;
        $config = recoveryConfiguration();
        if ($user['reset_expires_at'] && strtotime($user['reset_expires_at']) - (int) $config['reset_ttl_seconds'] > time() - 60) return;
        $expires = date('Y-m-d H:i:s', time() + (int) $config['reset_ttl_seconds']);
        $tokenHash = hash('sha256', $token);
        executeQuery($db, 'UPDATE nguoi_dung SET reset_token_hash=?,reset_expires_at=? WHERE id=?', [$tokenHash, $expires, $user['id']]);
        $link = $config['base_url'] . '/index.php?' . http_build_query(['page' => 'reset-password', 'token' => $token]);
        try {
            writeRecoveryMail($user['email'], $user['ho_ten'], $link, $expires);
        } catch (Throwable $exception) {
            executeQuery($db, 'UPDATE nguoi_dung SET reset_token_hash=NULL,reset_expires_at=NULL WHERE id=? AND reset_token_hash=?', [$user['id'], $tokenHash]);
            error_log((string) $exception);
        }
    } finally {
        // Giữ cùng thông báo và thời gian tối thiểu cho email có/không có tài khoản.
        $remaining = 200000 - (int) ((microtime(true) - $started) * 1000000);
        if ($remaining > 0) usleep($remaining);
    }
}

function resetTokenIsValid(PDO $db, string $token): bool
{
    if (!preg_match('/^[a-f0-9]{64}$/', $token)) return false;
    return (bool) executeQuery($db, 'SELECT id FROM nguoi_dung WHERE reset_token_hash=? AND reset_expires_at>NOW() LIMIT 1', [hash('sha256', $token)])->fetch();
}

function resetAccountPassword(PDO $db, array $input): void
{
    $token = inputString($input, 'token', 64);
    if (!preg_match('/^[a-f0-9]{64}$/', $token)) validationError('Liên kết không hợp lệ hoặc đã hết hạn.');
    $password = confirmedPassword($input);
    // UPDATE có điều kiện tiêu thụ token nguyên tử: hai lần gửi đồng thời chỉ một lần thành công.
    $statement = executeQuery($db, 'UPDATE nguoi_dung SET mat_khau=?,reset_token_hash=NULL,reset_expires_at=NULL,auth_version=auth_version+1 WHERE reset_token_hash=? AND reset_expires_at>NOW()', [password_hash($password, PASSWORD_DEFAULT), hash('sha256', $token)]);
    if ($statement->rowCount() !== 1) validationError('Liên kết không hợp lệ, đã sử dụng hoặc đã hết hạn.');
    unset($_SESSION['user']);
    session_regenerate_id(true);
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
}
