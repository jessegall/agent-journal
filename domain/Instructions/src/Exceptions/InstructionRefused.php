<?php

declare(strict_types=1);

namespace Domain\Instructions\Exceptions;

use App\Engine\Bus\Exceptions\DomainRefusal;

/**
 * Thrown when a change to an instruction is refused.
 */
final class InstructionRefused extends DomainRefusal
{
    /**
     * The refusal for approving or refusing one that is no open proposal.
     */
    public static function decided(int $number): self
    {
        return new self('instruction.decided', __('instructions.refused.decided', ['number' => $number]));
    }

    /**
     * The refusal for an agent that approves or refuses a proposal.
     */
    public static function onlyUsersApprove(int $number): self
    {
        return new self('instruction.only_users_approve', __('instructions.refused.only_users_approve', [
            'number' => $number,
        ]));
    }

    /**
     * The refusal for an agent that deletes an instruction that holds.
     */
    public static function onlyUsersChange(int $number): self
    {
        return new self('instruction.only_users_change', __('instructions.refused.only_users_change', [
            'number' => $number,
        ]));
    }
}
