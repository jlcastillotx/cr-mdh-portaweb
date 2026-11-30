<?php
// Placeholder de Drupal: diagnóstico de conectividad para validar la infraestructura de dev.
// Solo informa si hay conexión; nunca devuelve credenciales ni valores de secretos.
// Se reemplaza por el proyecto Drupal real.
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function tcp_ok(string $host, int $port): bool {
    if ($host === '') {
        return false;
    }
    $fp = @fsockopen($host, $port, $errno, $errstr, 3);
    if ($fp) {
        fclose($fp);
        return true;
    }
    return false;
}

$db = ['configurado' => getenv('DB_HOST') !== false && getenv('DB_HOST') !== ''];
if ($db['configurado']) {
    try {
        $pdo = new PDO(
            sprintf('mysql:host=%s;port=%s;dbname=%s', getenv('DB_HOST'), getenv('DB_PORT') ?: '3306', getenv('DB_NAME') ?: ''),
            getenv('DB_USER') ?: '',
            getenv('DB_PASSWORD') ?: '',
            [PDO::ATTR_TIMEOUT => 3, PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
        );
        $db['conexion'] = (bool) $pdo->query('SELECT 1')->fetchColumn();
    } catch (Throwable $e) {
        $db['conexion'] = false;
    }
}

$os = (string) getenv('OPENSEARCH_ENDPOINT');
$osHost = preg_replace('#^https?://#', '', $os);

echo json_encode([
    'servicio'   => 'drupal-placeholder',
    'metodo'     => $_SERVER['REQUEST_METHOD'] ?? '',
    'puerto_alb' => $_SERVER['HTTP_X_FORWARDED_PORT'] ?? null,
    'base_datos' => $db,
    'opensearch' => ['configurado' => $osHost !== '', 'tcp_443' => tcp_ok($osHost, 443)],
    'bucket_media_configurado' => (string) getenv('MEDIA_BUCKET') !== '',
    'hora'       => gmdate('c'),
], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
