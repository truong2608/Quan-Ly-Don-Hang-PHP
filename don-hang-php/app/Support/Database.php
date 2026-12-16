<?php
declare(strict_types=1);

function connectDatabase(): PDO
{
    $config = require dirname(__DIR__, 2) . '/config/database.php';
    $db = new PDO(
        "mysql:host={$config['host']};port={$config['port']};dbname={$config['name']};charset=utf8mb4",
        $config['user'],
        $config['pass'],
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ],
    );
    $db->exec("SET time_zone = '+07:00'");
    return $db;
}

function executeQuery(PDO $db, string $sql, array $params = []): PDOStatement
{
    $statement = $db->prepare($sql);
    $statement->execute($params);
    return $statement;
}

// Dữ liệu dùng để dựng các trang

function loadWorkspace(PDO $db): array
{
    $orders = executeQuery(
        $db,
        'SELECT d.*,k.ho_ten AS khach_hang_ten,k.sdt,k.email,n.ho_ten AS nguoi_tao FROM don_hang d JOIN khach_hang k ON k.id=d.khach_hang_id JOIN nguoi_dung n ON n.id=d.nguoi_dung_id ORDER BY d.id DESC',
    )->fetchAll();
    $items = executeQuery($db, 'SELECT * FROM chi_tiet_don_hang ORDER BY id')->fetchAll();
    $itemMap = [];
    foreach ($items as $item) {
        $itemMap[$item['don_hang_id']][] = $item;
    }
    foreach ($orders as &$order) {
        $order['items'] = $itemMap[$order['id']] ?? [];
        $order['history'] = json_decode($order['lich_su'], true, 512, JSON_THROW_ON_ERROR);
        unset($order['lich_su']);
    }
    return [
        'user' => $_SESSION['user'],
        'csrf' => $_SESSION['csrf'],
        'orders' => $orders,
        'customers' => executeQuery($db, 'SELECT * FROM khach_hang ORDER BY id DESC')->fetchAll(),
        'products' => executeQuery($db, 'SELECT * FROM san_pham ORDER BY id')->fetchAll(),
        'users' =>
            $_SESSION['user']['vai_tro'] === 'admin'
                ? executeQuery(
                    $db,
                    'SELECT id,ten_dang_nhap,ho_ten,email,vai_tro FROM nguoi_dung ORDER BY id',
                )->fetchAll()
                : [],
    ];
}
