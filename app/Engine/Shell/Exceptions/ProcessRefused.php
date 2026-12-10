<?php

declare(strict_types=1);

namespace App\Engine\Shell\Exceptions;

use RuntimeException;

/**
 * A change to a process refused, with the refusal code a caller answers by.
 */
final class ProcessRefused extends RuntimeException
{
    private function __construct(public readonly string $refusal, string $message)
    {
        parent::__construct($message);
    }

    /**
     * Refuses a process that has finished already.
     */
    public static function finished(string $processId): self
    {
        return new self('process.finished', "Process {$processId} has finished already.");
    }
}
