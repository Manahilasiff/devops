<?php

declare(strict_types=1);

namespace Nids;

final class Request
{
    /** @param array<string, mixed>|null $file one entry of $_FILES */
    public function __construct(
        public readonly string $method,
        public readonly string $path,
        public readonly ?string $origin = null,
        public readonly ?array $file = null,
        public readonly int $contentLength = 0,
    ) {
    }

    public static function fromGlobals(): self
    {
        $path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';

        return new self(
            $_SERVER['REQUEST_METHOD'] ?? 'GET',
            rtrim($path, '/') ?: '/',
            $_SERVER['HTTP_ORIGIN'] ?? null,
            $_FILES['file'] ?? null,
            (int) ($_SERVER['CONTENT_LENGTH'] ?? 0),
        );
    }
}
