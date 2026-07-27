<?php
declare(strict_types=1);

function quotation_config(): array
{
    $path = __DIR__ . '/private-data/quotation-config.php';
    if (!is_file($path)) {
        return [];
    }
    $config = require $path;
    return is_array($config) ? $config : [];
}

function quotation_db(): ?PDO
{
    static $pdo = false;
    if ($pdo instanceof PDO) {
        return $pdo;
    }
    $config = quotation_config();
    foreach (['db_host', 'db_name', 'db_user', 'db_password'] as $key) {
        if (empty($config[$key])) {
            return null;
        }
    }
    try {
        $dsn = sprintf(
            'mysql:host=%s;dbname=%s;charset=utf8mb4',
            $config['db_host'],
            $config['db_name']
        );
        $pdo = new PDO($dsn, $config['db_user'], $config['db_password'], [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
        quotation_install_schema($pdo);
        return $pdo;
    } catch (Throwable $error) {
        error_log('Quotation database error: ' . $error->getMessage());
        return null;
    }
}

function quotation_install_schema(PDO $pdo): void
{
    $pdo->exec("CREATE TABLE IF NOT EXISTS quotation_sequences (
        period CHAR(7) PRIMARY KEY,
        last_number INT UNSIGNED NOT NULL DEFAULT 0
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    $pdo->exec("CREATE TABLE IF NOT EXISTS quotations (
        id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        quotation_no VARCHAR(32) NOT NULL UNIQUE,
        quotation_date DATE NOT NULL,
        due_date VARCHAR(100) NOT NULL,
        customer_name VARCHAR(200) NOT NULL,
        customer_location VARCHAR(200) NOT NULL DEFAULT '',
        attention VARCHAR(200) NOT NULL DEFAULT '',
        work_completed TEXT NOT NULL,
        payment_notes TEXT NOT NULL,
        important_notes TEXT NOT NULL,
        subtotal DECIMAL(12,2) NOT NULL DEFAULT 0,
        tax DECIMAL(12,2) NOT NULL DEFAULT 0,
        grand_total DECIMAL(12,2) NOT NULL DEFAULT 0,
        status ENUM('Draft','Sent','Accepted','Paid','Cancelled') NOT NULL DEFAULT 'Draft',
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        INDEX idx_quotation_date (quotation_date),
        INDEX idx_status (status)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    $pdo->exec("CREATE TABLE IF NOT EXISTS quotation_items (
        id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        quotation_id BIGINT UNSIGNED NOT NULL,
        line_no INT UNSIGNED NOT NULL,
        description TEXT NOT NULL,
        quantity VARCHAR(40) NOT NULL,
        unit_price DECIMAL(12,2) NULL,
        display_amount VARCHAR(60) NOT NULL,
        line_total DECIMAL(12,2) NOT NULL DEFAULT 0,
        CONSTRAINT fk_quotation_items_quotation
            FOREIGN KEY (quotation_id) REFERENCES quotations(id) ON DELETE CASCADE,
        INDEX idx_quotation_id (quotation_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
}

function quotation_next_number(PDO $pdo, string $date): string
{
    $period = date('Y-m', strtotime($date));
    $pdo->prepare("INSERT INTO quotation_sequences (period, last_number)
        VALUES (?, 1) ON DUPLICATE KEY UPDATE last_number = LAST_INSERT_ID(last_number + 1)")
        ->execute([$period]);
    $sequence = (int)$pdo->lastInsertId();
    if ($sequence === 0) {
        $stmt = $pdo->prepare('SELECT last_number FROM quotation_sequences WHERE period = ?');
        $stmt->execute([$period]);
        $sequence = (int)$stmt->fetchColumn();
    }
    return sprintf('INV-%s %03d', $period, $sequence);
}

function quotation_json(array $payload, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($payload, JSON_UNESCAPED_SLASHES);
    exit;
}

