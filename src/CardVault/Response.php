<?php
declare(strict_types=1);

namespace App\CardVault;

final class Response
{
    public function __construct(
        public readonly string $body,
        public readonly int $status = 200,
        public readonly ?string $location = null,
        public readonly string $contentType = 'text/html; charset=UTF-8',
    ) {
    }

    public static function redirect(string $location, int $status = 303): self
    {
        return new self('', $status, $location);
    }

    public static function json(array $data, int $status = 200): self
    {
        return new self(
            json_encode($data, JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES),
            $status,
            null,
            'application/json; charset=UTF-8',
        );
    }
}
