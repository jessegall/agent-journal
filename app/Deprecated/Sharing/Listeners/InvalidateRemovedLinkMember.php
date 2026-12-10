<?php

declare(strict_types=1);

namespace App\Deprecated\Sharing\Listeners;

use App\Deprecated\Bus\Attributes\Listeners\InCommandTransaction;
use App\Deprecated\Bus\Contracts\CommandBus;
use App\Deprecated\Bus\Contracts\Events\Listener;
use App\Deprecated\Records\Events\LinkRemoved;
use App\Deprecated\Sharing\Commands\InvalidateLinkApprovals\InvalidateLinkApprovalsCommand;

/**
 * @deprecated
 */
#[InCommandTransaction]

/**
 * Ends the share approvals that rested on a removed link, in the transaction that removed it, so a rolled-back
 * removal leaves them approved.
 */
final readonly class InvalidateRemovedLinkMember implements Listener
{
    public function __construct(private CommandBus $commands) {}

    public function handle(LinkRemoved $event): void
    {
        $this->commands->run(new InvalidateLinkApprovalsCommand($event->linkId));
    }
}
