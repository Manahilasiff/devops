<?php

declare(strict_types=1);

namespace Nids;

/** An error whose message is safe to show to the user, with its HTTP status as the code. */
final class HttpException extends \RuntimeException
{
    public function __construct(int $status, string $message)
    {
        parent::__construct($message, $status);
    }
}
