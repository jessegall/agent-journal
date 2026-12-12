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
     * Refuses a process that has ended already.
     */
    public static function finished(string $processId): self
    {
        return new self('process.finished', "Process {$processId} has ended already.");
    }

    /**
     * Refuses a background process of an agent the journal runs no container for.
     */
    public static function noContainer(): self
    {
        return new self('process.no_container', 'The journal starts processes in an agent\'s own container, and you have none: run the command in the background of your own shell.');
    }
}
