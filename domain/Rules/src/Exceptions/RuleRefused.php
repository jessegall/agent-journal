<?php

declare(strict_types=1);

namespace Domain\Rules\Exceptions;

use App\Engine\Bus\Exceptions\DomainRefusal;

/**
 * Thrown when a change to a rule is refused.
 */
final class RuleRefused extends DomainRefusal
{
    /**
     * The refusal for a rule's text that is empty or too long.
     */
    public static function invalidText(string $value): self
    {
        return new self('rule.invalid_text', "A rule's text holds 1 to 2000 characters, not \"{$value}\".", 'text');
    }

    /**
     * The refusal for moving a rule that has ended.
     */
    public static function ended(int $number, string $status): self
    {
        return new self('rule.ended', "Rule {$number} has ended; it cannot move to {$status}.");
    }
}
