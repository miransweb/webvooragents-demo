<?php

declare(strict_types=1);

namespace App\Services\Exceptions;

class GenerationFailedException extends \RuntimeException
{
    public function __construct(
        string $message,
        public readonly string $stage = 'unknown',
        ?\Throwable $previous = null,
    ) {
        parent::__construct($message, 0, $previous);
    }
}
