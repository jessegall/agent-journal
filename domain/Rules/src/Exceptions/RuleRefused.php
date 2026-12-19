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
     * The refusal for moving a rule that has ended.
     */
    public static function ended(int $number, string $status): self
    {
        return new self('rule.ended', __('rules.refused.ended', [
            'number' => $number,
            'status' => $status,
        ]));
    }
}
