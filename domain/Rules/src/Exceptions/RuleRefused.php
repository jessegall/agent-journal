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

    /**
     * The refusal for an agent that approves a rule.
     */
    public static function onlyUsersApprove(int $number): self
    {
        return new self('rule.only_users_approve', __('rules.refused.only_users_approve', ['number' => $number]));
    }

    /**
     * The refusal for an agent that changes or deletes a rule that holds.
     */
    public static function onlyUsersChange(int $number): self
    {
        return new self('rule.only_users_change', __('rules.refused.only_users_change', ['number' => $number]));
    }
}
