<?php

declare(strict_types=1);

namespace Domain\Projects\Exceptions;

use RuntimeException;

/**
 * Thrown when a change to a project is refused; it has a refusal code.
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

    /**
     * The refusal of a link code that is not the one a project waits on, or that ran out.
     */
    public static function linkCodeRefused(): self
    {
        return new self('project.link_code_refused', "That link code is not waiting, or it ran out: make a new link line on the project's page.");
    }
}
