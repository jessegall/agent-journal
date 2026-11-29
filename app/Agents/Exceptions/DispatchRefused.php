<?php

declare(strict_types=1);

namespace App\Agents\Exceptions;

use App\Bus\Contracts\CommandRefusal;
use App\Concerns\RendersRefusal;
use App\Contracts\Refusals\CodedRefusal;
use App\Engine\Enums\RefusalCode;
use RuntimeException;

/**
 * A helper a parent may not dispatch as asked: no parent agent asks, the helper would work in another project, which
 * needs its owner's approval, or a writer that must finish on a clean worktree would share its files directly.
 */
final class DispatchRefused extends RuntimeException implements CodedRefusal, CommandRefusal
{
    use RendersRefusal;

    public function __construct(string $message, private readonly RefusalCode $refusalCode = RefusalCode::Forbidden)
    {
        parent::__construct($message);
    }

    public static function noParentAgent(): self
    {
        return new self('Only an agent with a running session dispatches a helper.');
    }

    public static function approvalNeeded(): self
    {
        return new self(
            'A helper on another project needs its owner\'s approval: ask the owner for it.',
            RefusalCode::AdmissionRefused,
        );
    }

    public static function cleanWorktreeNeedsIsolation(string $profile): self
    {
        return new self(
            "The profile {$profile} must finish on a clean worktree, so its helper works in a Git worktree of its own.",
            RefusalCode::InvalidInput,
        );
    }

    public static function decidedAlready(string $requestId): self
    {
        return new self("The helper request {$requestId} was decided already.", RefusalCode::Conflict);
    }

    public static function changedSinceSeen(string $requestId): self
    {
        return new self(
            "The helper request {$requestId} is not the one shown: ask the parent again.",
            RefusalCode::Conflict,
        );
    }

    public static function parentGone(string $requestId): self
    {
        return new self(
            "The agent that asked for helper request {$requestId} no longer runs that session.",
            RefusalCode::StateBlocked,
        );
    }

    public function refusalCode(): RefusalCode
    {
        return $this->refusalCode;
    }

    protected function status(): int
    {
        return 403;
    }
}
