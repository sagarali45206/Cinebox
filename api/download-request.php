<?php
declare(strict_types=1);

header('Cache-Control: no-store');
header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');

function respond(int $status, array $body): void
{
    http_response_code($status);
    echo json_encode($body, JSON_UNESCAPED_SLASHES);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    respond(405, ['error' => 'Method not allowed.']);
}

$contentType = strtolower(trim(explode(';', $_SERVER['CONTENT_TYPE'] ?? '')[0]));
if ($contentType !== 'application/json') {
    respond(415, ['error' => 'Expected a JSON request.']);
}

$origin = $_SERVER['HTTP_ORIGIN'] ?? '';
$originHost = $origin !== '' ? parse_url($origin, PHP_URL_HOST) : null;
$requestHost = parse_url('//' . ($_SERVER['HTTP_HOST'] ?? ''), PHP_URL_HOST);
if (!is_string($originHost) || !is_string($requestHost) ||
    strcasecmp($originHost, $requestHost) !== 0) {
    respond(403, ['error' => 'Request origin is not allowed.']);
}

$rawInput = file_get_contents('php://input');
if (!is_string($rawInput)) {
    respond(400, ['error' => 'Invalid request data.']);
}

try {
    $input = json_decode($rawInput, true, 512, JSON_THROW_ON_ERROR);
} catch (JsonException $error) {
    respond(400, ['error' => 'Invalid request data.']);
}

if (!is_array($input)) {
    respond(400, ['error' => 'Invalid request data.']);
}
if (isset($input['website']) && $input['website'] !== '') {
    respond(400, ['error' => 'Invalid request data.']);
}
if (($input['consent'] ?? false) !== true) {
    respond(422, ['error' => 'Consent is required.']);
}

$name = $input['name'] ?? null;
$email = $input['email'] ?? null;
$country = $input['country'] ?? null;
if (!is_string($name) || !is_string($email) || !is_string($country)) {
    respond(422, ['error' => 'Name, email, and country are required.']);
}

$name = trim($name);
$email = strtolower(trim($email));
$country = trim($country);
$nameLength = preg_match_all('/./us', $name);
$countryLength = preg_match_all('/./us', $country);
if ($name === '' || $nameLength === false || $nameLength > 120 ||
    preg_match('/[\x00-\x1F\x7F]/', $name) ||
    strlen($email) > 254 || filter_var($email, FILTER_VALIDATE_EMAIL) === false ||
    $country === '' || $countryLength === false || $countryLength > 100 ||
    preg_match('/[\x00-\x1F\x7F]/', $country)) {
    respond(422, ['error' => 'Please enter a valid name, email, and country.']);
}

require_once __DIR__ . '/../includes/database.php';

try {
    $database = cineboxDatabase();
    $request = $database->prepare(
        'INSERT INTO download_requests (name, email, country) VALUES (:name, :email, :country)'
    );
    $request->execute([
        'name' => $name,
        'email' => $email,
        'country' => $country,
    ]);
    respond(201, ['ok' => true]);
} catch (Throwable $error) {
    error_log('CineBox download request could not be recorded: ' . get_class($error));
    respond(500, ['error' => 'Could not save the download request.']);
}
