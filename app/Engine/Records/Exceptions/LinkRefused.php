<?php

declare(strict_types=1);

namespace App\Engine\Records\Exceptions;

use RuntimeException;

/**
 * A link refused, with the refusal code a caller answers by.
 */
final class LinkRefused extends RuntimeException
{
    private function __construct(public readonly string $refusal, string $message)
    {
        parent::__construct($message);
    }

    /**
     * Refuses a link between two records that are linked already.
     */
    public static function alreadyLinked(string $source, string $target): self
    {
        return new self('link.already_linked', "{$source} and {$target} are linked already.");
    }

    /**
     * Refuses a link from a record to itself.
     */
    public static function toItself(string $record): self
    {
        return new self('link.to_itself', "{$record} cannot be linked to itself.");
    }
}
