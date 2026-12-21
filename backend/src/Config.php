<?php

declare(strict_types=1);

namespace Nids;

/** Settings read from environment variables (see .env.example in the project root). */
final class Config
{
    public const MAX_UPLOAD_MB = 100;

    /** @param list<string> $allowedOrigins */
    public function __construct(
        public readonly string $mlServiceUrl,
        public readonly string $storageDir,
        public readonly array $allowedOrigins,
    ) {
    }

    public static function fromEnvironment(): self
    {
        $origins = getenv('CORS_ALLOWED_ORIGINS') ?: 'http://localhost:3001,http://127.0.0.1:3001';

        return new self(
            rtrim(getenv('ML_SERVICE_URL') ?: 'http://127.0.0.1:8001', '/'),
            getenv('STORAGE_DIR') ?: dirname(__DIR__) . '/storage',
            array_values(array_filter(array_map('trim', explode(',', $origins)))),
        );
    }
}
