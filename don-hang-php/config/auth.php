<?php
// Hộp thư thử nghiệm chỉ lưu tệp trên máy, không gửi email ra Internet.
return [
    'base_url' => rtrim(getenv('APP_URL') ?: 'http://localhost/don-hang-php', '/'),
    'mailbox_directory' => getenv('MAILBOX_DIRECTORY') ?: dirname(__DIR__) . '/storage/mail',
    'reset_ttl_seconds' => 900,
];
