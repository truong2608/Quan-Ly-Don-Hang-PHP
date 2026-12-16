<?php
declare(strict_types=1);

function normaliseOrderInput(PDO $db, array $input): array
{
    $items = [];
    $quantities = $input['quantities'] ?? [];
    if (!is_array($quantities)) {
        validationError('Danh sách sản phẩm không hợp lệ.');
    }
    foreach ($quantities as $productId => $value) {
        $quantity = inputInteger($value === '' ? 0 : $value, 0, 9999);
        if ($quantity > 0) {
            $items[] = ['sp_id' => inputInteger($productId), 'so_luong' => $quantity];
        }
    }
    $input['items'] = $items;
    if (requestText($input, 'dia_chi_giao_hang') === '') {
        $customer = executeQuery($db, 'SELECT dia_chi FROM khach_hang WHERE id=?', [
            inputInteger($input['khach_hang_id'] ?? 0),
        ])->fetch();
        $input['dia_chi_giao_hang'] = $customer['dia_chi'] ?? '';
    }
    return $input;
}

function dispatchWebAction(PDO $db, string $action, array $input): never
{
    if ($action === 'save_order') {
        $orderInput = normaliseOrderInput($db, $input);
        $result = saveOrder($db, $orderInput);
        flashMessage('Đã lưu đơn hàng và cập nhật tồn kho.');
        redirectTo('order-detail', ['id' => $result['id']]);
    }
    if ($action === 'status' || $action === 'delete_order') {
        mutateOrder($db, $input, $action);
        flashMessage($action === 'status' ? 'Đã cập nhật trạng thái đơn hàng.' : 'Đã xóa đơn hàng.');
        redirectTo(
            $action === 'status' ? 'order-detail' : 'orders',
            $action === 'status' ? ['id' => $input['id']] : [],
        );
    }
    $handlers = [
        'save_customer' => ['saveCustomer', 'customers'],
        'save_product' => ['saveProduct', 'products'],
        'save_user' => ['saveUser', 'users'],
    ];
    if (isset($handlers[$action])) {
        [$handler, $destination] = $handlers[$action];
        $handler($db, $input);
        flashMessage('Đã lưu thông tin thành công.');
        redirectTo($destination);
    }
    if (in_array($action, ['delete_customer', 'delete_product'], true)) {
        deleteCatalogRecord($db, $input, $action);
        flashMessage('Đã xóa thông tin.');
        redirectTo($action === 'delete_customer' ? 'customers' : 'products');
    }
    throw new HttpException('Chức năng không tồn tại.', 404);
}

function handleWebRequest(PDO $db): array
{
    $allowed = [
        'overview',
        'orders',
        'order-form',
        'order-detail',
        'customers',
        'products',
        'users',
        'entity-form',
        'customer-history',
        'reports',
        'confirm',
        'invoice',
        'export',
        'login',
        'register',
        'forgot-password',
        'reset-password',
        'guide',
    ];
    $page = requestText($_GET, 'page', 'overview');
    $error = '';
    $values = $_POST;
    $preview = false;
    $authPages = ['login', 'register', 'forgot-password', 'reset-password'];
    $resetToken = requestText($_POST, 'token', requestText($_GET, 'token'));
    $resetValid = false;
    $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
    try {
        if (!in_array($page, $allowed, true)) {
            throw new HttpException('Trang không tồn tại.', 404);
        }
        if (!empty($_SESSION['user'])) {
            requireUser($db);
        }
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            verifyCsrf();
            $action = requestText($_POST, 'action');
            if ($action === 'login') {
                loginUser($db, $_POST);
                redirectTo('overview');
            }
            if ($action === 'register') {
                registerAccount($db, $_POST);
                flashMessage('Đăng ký thành công. Bạn có thể đăng nhập bằng tài khoản mới.');
                redirectTo('login');
            }
            if ($action === 'forgot_password') {
                requestPasswordReset($db, $_POST);
                flashMessage('Nếu email khớp với tài khoản, liên kết đặt lại mật khẩu đã được gửi đến hộp thư thử nghiệm trên máy.');
                redirectTo('forgot-password', ['sent' => '1']);
            }
            if ($action === 'reset_password') {
                resetAccountPassword($db, $_POST);
                flashMessage('Mật khẩu đã được cập nhật. Vui lòng đăng nhập lại.');
                redirectTo('login');
            }
            requireUser($db);
            if ($action === 'logout') {
                logoutUser($db, []);
                redirectTo('login');
            }
            if ($action === 'preview_order') {
                normaliseOrderInput($db, $_POST);
                $page = 'order-form';
                $preview = true;
            } else {
                dispatchWebAction($db, $action, $_POST);
            }
        }
    } catch (Throwable $exception) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        $error = errorMessage($exception);
        http_response_code(
            $exception instanceof HttpException
                ? $exception->status
                : ($exception instanceof InvalidArgumentException
                    ? 422
                    : 500),
        );
        if (!in_array($page, $allowed, true)) {
            $page = 'error';
        }
    }

    $workspace = ['orders' => [], 'customers' => [], 'products' => [], 'users' => []];
    if (empty($_SESSION['user'])) {
        if (!in_array($page, $authPages, true)) $page = 'login';
    } else {
        $workspace = loadWorkspace($db);
        if (in_array($page, ['login', 'register', 'forgot-password'], true)) {
            redirectTo('overview');
        }
        if ($page === 'users' && !isAdmin()) {
            http_response_code(403);
            $error = 'Trang này dành cho quản trị viên.';
            $page = 'error';
        }
    }
    $id = max(0, (int) (is_scalar($_GET['id'] ?? null) ? $_GET['id'] : 0));
    $record = null;
    $entity = requestText($_GET, 'entity', 'customers');
    if (!in_array($entity, ['customers', 'products', 'users'], true)) {
        $entity = 'customers';
    }
    try {
        if (in_array($page, ['order-form', 'order-detail', 'invoice'], true)) {
            $record = $id ? findRecord($workspace['orders'], $id) : null;
            if (($id || $page !== 'order-form') && !$record) {
                throw new HttpException('Không tìm thấy đơn hàng.', 404);
            }
            if ($page === 'order-form' && $record && $record['trang_thai'] !== 'pending') {
                throw new HttpException('Chỉ được sửa đơn đang chờ xác nhận.', 422);
            }
        }
        if ($page === 'entity-form') {
            if ($entity !== 'customers') {
                requireAdmin();
            }
            $record = $id ? findRecord($workspace[$entity], $id) : null;
            if ($id && !$record) {
                throw new HttpException('Không tìm thấy thông tin.', 404);
            }
        }
        if ($page === 'customer-history') {
            $record = findRecord($workspace['customers'], $id);
            if (!$record) {
                throw new HttpException('Không tìm thấy khách hàng.', 404);
            }
        }
        $filters = orderFilters($_GET);
        if ($page === 'export') {
            exportOrdersCsv(filterOrders($workspace['orders'], $filters));
        }
    } catch (Throwable $exception) {
        $error = errorMessage($exception);
        http_response_code($exception instanceof HttpException ? $exception->status : 422);
        $page = 'error';
        $filters = ['status' => 'all', 'q' => '', 'from' => '', 'to' => '', 'sort' => 'newest'];
    }
    if ($page === 'reset-password') $resetValid = resetTokenIsValid($db, $resetToken);
    $flash = (string) ($_SESSION['flash'] ?? '');
    unset($_SESSION['flash']);
    return compact(
        'page',
        'workspace',
        'record',
        'entity',
        'id',
        'values',
        'preview',
        'error',
        'flash',
        'filters',
        'resetToken',
        'resetValid',
    );
}
