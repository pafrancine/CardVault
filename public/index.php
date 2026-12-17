<?php
declare(strict_types=1);

use App\CardVault\Application;
use App\CardVault\DatabaseConfig;
use App\CardVault\LoggerFactory;
use Symfony\Component\Dotenv\Dotenv;

$root = dirname(__DIR__);
$logger = null;

try {
    require $root . '/vendor/autoload.php';
    (new Dotenv())->load($root . '/.env');
    $logger = LoggerFactory::create($root);

    $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
    if (!in_array($method, ['GET', 'POST'], true)) {
        http_response_code(405);
        header('Allow: GET, POST');
        header('Content-Type: text/plain; charset=UTF-8');
        echo 'Method not allowed.';
        return;
    }

    session_name('cis334_card_vault');
    session_set_cookie_params([
        'path' => '/',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    if (!session_start()) {
        throw new RuntimeException('The Card Vault session could not be started.');
    }

    $config = DatabaseConfig::fromEnvironment('CARDVAULT_');
    $response = (new Application($root, $config, $logger, $_SESSION))->run($method, $_GET, $_POST);
} catch (Throwable $error) {
    try {
        if ($logger !== null) {
            $logger->error('Card Vault request failed.', ['exception' => $error]);
        } else {
            // Log only the exception type: messages may contain connection details.
            error_log('Card Vault failed: ' . $error::class);
        }
    } catch (Throwable) {
        error_log('Card Vault diagnostics unavailable.');
    }

    http_response_code(500);
    header('Content-Type: text/html; charset=UTF-8');
    echo '<!doctype html><html lang="en"><meta charset="UTF-8">'
        . '<title>Card Vault unavailable</title><h1>Card Vault could not be displayed.</h1>'
        . '<p>Check the configuration and the log in storage/logs/cardvault.</p></html>';
    return;
}

http_response_code($response->status);
if ($response->location !== null) {
    header('Location: ' . $response->location, true, $response->status);
    return;
}

header('Content-Type: ' . $response->contentType);
echo $response->body;
