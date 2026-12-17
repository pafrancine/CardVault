<?php
declare(strict_types=1);

namespace App\CardVault;

use RuntimeException;

class InvalidCsrfTokenException extends RuntimeException
{
}
