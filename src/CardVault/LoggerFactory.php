<?php
declare(strict_types=1);

namespace App\CardVault;

use Monolog\Formatter\JsonFormatter;
use Monolog\Handler\StreamHandler;
use Monolog\Level;
use Monolog\Logger;

final class LoggerFactory
{
    public static function create(string $root): Logger
    {
        $directory = $root . '/storage/logs/cardvault';

        $errorHandler = new StreamHandler($directory . '/errors.log', Level::Error);
        $errorHandler->setFormatter(new JsonFormatter());

        $activityHandler = new StreamHandler($directory . '/card-vault.log', Level::Debug, true);
        $activityHandler->setFormatter(new JsonFormatter());

        $logger = new Logger('card_vault');
        $logger->pushHandler($errorHandler);
        $logger->pushHandler($activityHandler);
        return $logger;
    }
}
