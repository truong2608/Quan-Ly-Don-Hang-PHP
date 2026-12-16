<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit;
}

if (PHP_VERSION_ID < 80200 || !extension_loaded('pdo_mysql') || !extension_loaded('mbstring')) {
    fwrite(STDERR, "Can PHP 8.2 tro len voi pdo_mysql va mbstring. Hay dung php.exe cua XAMPP.\n");
    exit(1);
}

try {
    $config = require dirname(__DIR__) . '/config/database.php';
    $name = $config['name'];
    if (!preg_match('/\A[A-Za-z0-9_]{1,64}\z/', $name)) {
        throw new RuntimeException('Ten co so du lieu chi duoc dung chu cai, so va dau gach duoi.');
    }

    $schema = file_get_contents(__DIR__ . '/schema.sql');
    if ($schema === false || !preg_match('/^CREATE TABLE IF NOT EXISTS /m', $schema, $firstTable, PREG_OFFSET_CAPTURE)) {
        throw new RuntimeException('Khong tim thay dinh nghia bang trong database/schema.sql.');
    }
    $tableSql = substr($schema, $firstTable[0][1]);
    preg_match_all('/^CREATE TABLE IF NOT EXISTS ([a-z_]+)\s*\(/m', $tableSql, $matches);
    $expectedTables = $matches[1];
    if (count($expectedTables) !== 5) {
        throw new RuntimeException('Schema phai co dung 5 bang.');
    }
    sort($expectedTables);

    $db = new PDO(
        "mysql:host={$config['host']};port={$config['port']};charset=utf8mb4",
        $config['user'],
        $config['pass'],
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::MYSQL_ATTR_MULTI_STATEMENTS => false],
    );
    $findDatabase = $db->prepare('SELECT SCHEMA_NAME FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = ?');
    $findDatabase->execute([$name]);
    if ($findDatabase->fetchColumn() === false) {
        $db->exec("CREATE DATABASE `$name` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    }
    $findDatabase->closeCursor();
    $db->exec("USE `$name`");
    $tables = $db->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
    sort($tables);

    if ($tables !== [] && $tables !== $expectedTables) {
        throw new RuntimeException('Co so du lieu da co bang khac voi bo cai. Dat name moi trong config/database.php de cai rieng.');
    }

    if ($tables === []) {
        foreach (preg_split('/;\s*(?:\r?\n|\z)/', trim($tableSql), -1, PREG_SPLIT_NO_EMPTY) as $sql) {
            $db->exec($sql);
        }
    } else {
        foreach ($expectedTables as $table) {
            if ($db->query("SELECT 1 FROM `$table` LIMIT 1")->fetchColumn() !== false) {
                echo "Da tim thay du lieu. Hay dang nhap bang tai khoan hien co.\n";
                exit;
            }
        }
    }
    require __DIR__ . '/seed.php';
    echo "Cai dat xong 5 bang va du lieu mau.\n";
} catch (Throwable $error) {
    fwrite(STDERR, "Cai dat chua thanh cong: " . $error->getMessage() . "\n");
    fwrite(STDERR, "Kiem tra MySQL trong XAMPP va thong tin trong config/database.php.\n");
    exit(1);
}
