<?php

declare(strict_types=1);

namespace Nids;

/** What the API needs from the ML service. Tests replace it with a stub. */
interface MlGateway
{
    /** @return array<string, mixed> */
    public function health(): array;

    /** @return array<string, mixed> */
    public function predict(string $csvPath, string $filename): array;
}
