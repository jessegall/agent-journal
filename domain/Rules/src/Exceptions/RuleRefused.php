<?php

declare(strict_types=1);

namespace Domain\Rules\Exceptions;

use RuntimeException;

/**
 * A rule refused a change, with the refusal code a caller answers by.
 */
final class RuleRefused extends RuntimeException
{
    private function __construct(public readonly string $refusal, string $message)
    {
        parent::__construct($message);
    }

    /**
     * The refusal for a rule's text that is empty or too long.
     */
    public static function invalidText(string $value): self
    {
        return new self('rule.invalid_text', "A rule's text holds 1 to 2000 characters, not \"{$value}\".");
    }

    /**
     * The refusal for moving a rule that has ended.
     */
    public static function ended(int $number, string $status): self
    {
        return new self('rule.ended', "Rule {$number} has ended; it cannot move to {$status}.");
    }
}
