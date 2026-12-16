<?php
declare(strict_types=1);

function e(mixed $value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function pageUrl(string $page, array $parameters = []): string
{
    return 'index.php?' . http_build_query(['page' => $page] + $parameters);
}

function money(mixed $amount): string
{
    return number_format((float) $amount, 0, ',', '.') . ' ₫';
}

function shortMoney(float $amount): string
{
    return $amount >= 1000000 ? number_format($amount / 1000000, 1, ',', '.') . ' tr' : money($amount);
}

function dateText(string $date, bool $withTime = false): string
{
    return date($withTime ? 'H:i d/m/Y' : 'd/m/Y', strtotime($date));
}

function orderCode(mixed $id): string
{
    return 'DH' . str_pad((string) $id, 5, '0', STR_PAD_LEFT);
}

function initials(string $name): string
{
    $parts = array_slice(preg_split('/\s+/u', trim($name)), -2);
    return mb_strtoupper(implode('', array_map(fn($part) => mb_substr($part, 0, 1), $parts)));
}

function statusLabels(): array
{
    return [
        'pending' => 'Chờ xác nhận',
        'confirmed' => 'Đã xác nhận',
        'shipping' => 'Đang giao',
        'completed' => 'Hoàn tất',
        'cancelled' => 'Đã hủy',
    ];
}

function nextStatuses(): array
{
    return ['pending' => 'confirmed', 'confirmed' => 'shipping', 'shipping' => 'completed'];
}

function statusBadge(string $status): string
{
    return '<span class="badge ' . e($status) . '">' . e(statusLabels()[$status] ?? $status) . '</span>';
}

function icon(string $name): string
{
    static $icons;
    $icons ??= require dirname(__DIR__, 2) . '/config/icons.php';
    return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">' .
        ($icons[$name] ?? $icons['box']) .
        '</svg>';
}

function csrfField(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e($_SESSION['csrf']) . '">';
}

function findRecord(array $records, int $id): ?array
{
    foreach ($records as $record) {
        if ((int) $record['id'] === $id) {
            return $record;
        }
    }
    return null;
}

function requestText(array $source, string $key, string $default = ''): string
{
    return isset($source[$key]) && is_string($source[$key]) ? trim($source[$key]) : $default;
}

function isAdmin(): bool
{
    return ($_SESSION['user']['vai_tro'] ?? '') === 'admin';
}

function renderPagination(string $page, int $count, int $current, int $size, array $parameters = []): void
{
    $pages = max(1, (int) ceil($count / $size));
    echo '<div class="pagination"><span>Hiển thị ' .
        ($count ? ($current - 1) * $size + 1 : 0) .
        '–' .
        min($current * $size, $count) .
        ' trong ' .
        $count .
        ' kết quả</span><div class="pages">';
    for ($number = 1; $number <= $pages; $number++) {
        echo '<a class="page-link ' .
            ($current === $number ? 'active' : '') .
            '" href="' .
            e(pageUrl($page, array_merge($parameters, ['p' => $number]))) .
            '"' .
            ($current === $number ? ' aria-current="page"' : '') .
            '>' .
            $number .
            '</a>';
    }
    echo '</div></div>';
}

// Yêu cầu và phản hồi HTTP
class HttpException extends RuntimeException
{
    public function __construct(string $message, public readonly int $status)
    {
        parent::__construct($message);
    }
}

function redirectTo(string $page, array $parameters = []): never
{
    header('Location: ' . pageUrl($page, $parameters), true, 303);
    exit();
}

function verifyCsrf(): void
{
    $token = $_POST['csrf_token'] ?? '';
    if (!is_string($token) || !hash_equals($_SESSION['csrf'], $token)) {
        throw new HttpException('Phiên làm việc hết hạn. Hãy tải lại trang rồi thử lại.', 403);
    }
}

function errorMessage(Throwable $error): string
{
    if ($error instanceof HttpException || $error instanceof InvalidArgumentException) {
        return $error->getMessage();
    }
    error_log((string) $error);
    if ($error instanceof PDOException && $error->getCode() === '23000') {
        return 'Dữ liệu đang được sử dụng hoặc tên đăng nhập đã tồn tại.';
    }
    return 'Không thể xử lý yêu cầu. Kiểm tra MySQL và cấu hình trong config/database.php.';
}

function flashMessage(string $message): void
{
    $_SESSION['flash'] = $message;
}

// Kiểm tra dữ liệu nhập
function validationError(string $message): never
{
    throw new InvalidArgumentException($message);
}

function inputString(array $data, string $key, int $max = 500, bool $required = true): string
{
    $value = trim((string) ($data[$key] ?? ''));
    if (($required && $value === '') || mb_strlen($value) > $max) {
        validationError("Trường $key bị thiếu hoặc vượt quá $max ký tự.");
    }
    return $value;
}

function inputInteger(mixed $value, int $min = 1, int $max = 1000000000): int
{
    if (filter_var($value, FILTER_VALIDATE_INT) === false || (int) $value < $min || (int) $value > $max) {
        validationError('Giá trị số không hợp lệ.');
    }
    return (int) $value;
}
