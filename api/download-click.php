<?php
declare(strict_types=1);

header('Cache-Control: no-store');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    http_response_code(405);
    exit;
}

$origin = $_SERVER['HTTP_ORIGIN'] ?? '';
$originHost = $origin !== '' ? parse_url($origin, PHP_URL_HOST) : null;
$requestHost = parse_url('//' . ($_SERVER['HTTP_HOST'] ?? ''), PHP_URL_HOST);
if (is_string($originHost) && is_string($requestHost) &&
    strcasecmp($originHost, $requestHost) !== 0) {
    http_response_code(403);
    exit;
}

require_once __DIR__ . '/../includes/database.php';

try {
    $statement = cineboxDatabase()->prepare(
        "INSERT INTO download_clicks (source) VALUES ('download-button')"
    );
    $statement->execute();
    http_response_code(204);
} catch (Throwable $error) {
    error_log('CineBox download click could not be recorded: ' . get_class($error));
    http_response_code(500);
    echo 'Could not record the download click.';
}
