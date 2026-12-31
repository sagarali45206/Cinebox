<?php
declare(strict_types=1);

ini_set('session.use_strict_mode', '1');
session_set_cookie_params([
    'lifetime' => 0,
    'path' => '/',
    'secure' => true,
    'httponly' => true,
    'samesite' => 'Strict',
]);
session_start();

header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: same-origin');

if (isset($_SESSION['admin'], $_SESSION['last_activity']) &&
    time() - (int) $_SESSION['last_activity'] > 28800) {
    unset($_SESSION['admin'], $_SESSION['last_activity']);
    session_regenerate_id(true);
}

if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$errorMessage = '';
$adminPassword = getenv('ADMIN_PASSWORD');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $submittedToken = $_POST['csrf_token'] ?? '';
    if (!is_string($submittedToken) ||
        !hash_equals($_SESSION['csrf_token'], $submittedToken)) {
        http_response_code(400);
        $errorMessage = 'Your session expired. Reload the page and try again.';
    } elseif (($_POST['action'] ?? '') === 'logout') {
        unset($_SESSION['admin'], $_SESSION['last_activity']);
        session_regenerate_id(true);
        header('Location: admin.php');
        exit;
    } elseif (!is_string($adminPassword) || strlen($adminPassword) < 12) {
        http_response_code(503);
        $errorMessage = 'Admin access is not configured. Set ADMIN_PASSWORD in Wasmer.';
    } else {
        $submittedPassword = $_POST['password'] ?? '';
        if (is_string($submittedPassword) && hash_equals($adminPassword, $submittedPassword)) {
            session_regenerate_id(true);
            $_SESSION['admin'] = true;
            $_SESSION['last_activity'] = time();
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
            header('Location: admin.php');
            exit;
        }
        http_response_code(401);
        $errorMessage = 'Incorrect password.';
    }
}

$isAdmin = ($_SESSION['admin'] ?? false) === true;
$totalClicks = 0;
$todayClicks = 0;
$totalRequests = 0;
$todayRequests = 0;
$records = [];
$dataError = '';

if ($isAdmin) {
    $_SESSION['last_activity'] = time();
    try {
        require_once __DIR__ . '/includes/database.php';
        $database = cineboxDatabase();
        $totalClicks = (int) $database->query(
            'SELECT COUNT(*) FROM download_clicks'
        )->fetchColumn();
        $todayClicks = (int) $database->query(
            'SELECT COUNT(*) FROM download_clicks WHERE clicked_at >= UTC_DATE()'
        )->fetchColumn();
        $totalRequests = (int) $database->query(
            'SELECT COUNT(*) FROM download_requests'
        )->fetchColumn();
        $todayRequests = (int) $database->query(
            'SELECT COUNT(*) FROM download_requests WHERE requested_at >= UTC_DATE()'
        )->fetchColumn();
        $records = $database->query(
            "SELECT name, email, country,
                    DATE_FORMAT(requested_at, '%Y-%m-%d %H:%i:%s') AS requested_at
             FROM download_requests
             ORDER BY requested_at DESC
             LIMIT 100"
        )->fetchAll();
    } catch (Throwable $error) {
        error_log('CineBox admin stats could not be loaded: ' . get_class($error));
        $dataError = 'Could not load stats. Check the MySQL connection and database table.';
    }
}

function escapeHtml(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <meta name="theme-color" content="#080b16">
  <title>Download stats — CineBox</title>
  <link rel="icon" href="assets/cinebox-logo/cinebox-icon-512.png" type="image/png">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Space+Grotesk:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="assets/admin.css">
</head>
<body>
  <header class="admin-header admin-wrap">
    <a class="brand" href="index.html"><img src="assets/cinebox-logo/cinebox-icon-512.png" alt=""><span>CINE<span>BOX</span></span></a>
    <a class="back-link" href="index.html">Back to website ↗</a>
  </header>
  <main class="admin-wrap">
    <h1>Download stats</h1>
    <p class="intro">Download clicks and the details submitted to start each APK download.</p>
    <?php if ($errorMessage !== ''): ?>
      <p class="notice" role="alert"><?= escapeHtml($errorMessage) ?></p>
    <?php endif; ?>
    <?php if (!$isAdmin): ?>
      <section class="panel login-panel">
        <form method="post" action="admin.php">
          <input type="hidden" name="csrf_token" value="<?= escapeHtml($_SESSION['csrf_token']) ?>">
          <label for="password">Admin password</label>
          <input id="password" name="password" type="password" autocomplete="current-password" required>
          <button type="submit">Sign in</button>
        </form>
      </section>
    <?php else: ?>
      <?php if ($dataError !== ''): ?>
        <p class="notice" role="alert"><?= escapeHtml($dataError) ?></p>
      <?php endif; ?>
      <form class="admin-toolbar" method="post" action="admin.php">
        <input type="hidden" name="csrf_token" value="<?= escapeHtml($_SESSION['csrf_token']) ?>">
        <input type="hidden" name="action" value="logout">
        <button class="secondary" type="submit">Sign out</button>
      </form>
      <div class="stat-grid">
        <article class="stat-card"><small>ALL-TIME CLICKS</small><strong><?= number_format($totalClicks) ?></strong></article>
        <article class="stat-card"><small>CLICKS TODAY (UTC)</small><strong><?= number_format($todayClicks) ?></strong></article>
        <article class="stat-card"><small>DETAILS SUBMITTED</small><strong><?= number_format($totalRequests) ?></strong></article>
        <article class="stat-card"><small>REQUESTS TODAY (UTC)</small><strong><?= number_format($todayRequests) ?></strong></article>
      </div>
      <div class="panel records">
        <h2>Recent download requests <span>(latest 100)</span></h2>
        <table>
          <thead><tr><th>NAME</th><th>EMAIL</th><th>COUNTRY</th><th>REQUESTED (UTC)</th></tr></thead>
          <tbody>
            <?php if ($records === []): ?>
              <tr><td class="empty" colspan="4">No download requests recorded yet.</td></tr>
            <?php else: ?>
              <?php foreach ($records as $record): ?>
                <tr>
                  <td><?= escapeHtml((string) $record['name']) ?></td>
                  <td><?= escapeHtml((string) $record['email']) ?></td>
                  <td><?= escapeHtml((string) $record['country']) ?></td>
                  <td><?= escapeHtml((string) $record['requested_at']) ?></td>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </main>
</body>
</html>
