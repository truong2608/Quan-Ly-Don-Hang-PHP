<?php
declare(strict_types=1);

require_once __DIR__ . '/app/bootstrap.php';

try {
    $context = handleWebRequest(connectDatabase());
} catch (Throwable $exception) {
    http_response_code(503);
    $context = [
        'page' => 'error',
        'error' => errorMessage($exception),
        'flash' => '',
        'workspace' => ['orders' => [], 'customers' => [], 'products' => [], 'users' => []],
    ];
}
extract($context, EXTR_SKIP);
require __DIR__ . '/views/layout.php';
