<?php

declare(strict_types=1);

namespace Domain\Projects\Exceptions;

use RuntimeException;

/**
 * A project refused a change, with the refusal code a caller answers by.
 */
final class ProjectRefused extends RuntimeException
{
    private function __construct(public readonly string $refusal, string $message)
    {
        parent::__construct($message);
    }

    /**
     * The refusal for a project's name that is empty or too long.
     */
    public static function invalidName(string $value): self
    {
        return new self('project.invalid_name', "A project's name holds 1 to 120 characters, not \"{$value}\".");
    }
}
