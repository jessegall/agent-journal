<?php

declare(strict_types=1);

namespace App\Inboxes\Commands\LeaveInbox;

use App\Bus\Attributes\Atomic;
use App\Bus\Contracts\CommandHandler;
use App\Inboxes\Commands\RemoveInboxMembers\RemoveInboxMembersCommand;
use App\Inboxes\Models\Inbox;
use App\Resolvers\Inboxes\InboxResolver;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Load;
use App\Support\Resolver\Attributes\Lock;
use Generator;

/**
 * Checks the caller is a member, then removes its membership; it raises no event of its own.
 */
#[Atomic]
final readonly class LeaveInboxHandler implements CommandHandler
{
    /**
     * @param  InboxResolver<Inbox>  $inbox
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Bind, Lock, Load('activeMembers')]
        private InboxResolver $inbox,

    ) {}

    /**
     * @return Generator<int, RemoveInboxMembersCommand, mixed, void>
     */
    public function handle(LeaveInboxCommand $command): Generator
    {
        $caller = $command->actor();
        $this->inbox->resolve()->assertChangeableBy($caller);

        yield new RemoveInboxMembersCommand($command->inboxId, [$caller]);
    }
}
