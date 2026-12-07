<?php

declare(strict_types=1);

namespace App\Inboxes\Commands\LeaveInbox;

use App\Bus\Attributes\Atomic;
use App\Bus\Contracts\CommandHandler;
use App\Inboxes\Commands\RemoveInboxMembers\RemoveInboxMembersCommand;
use App\Inboxes\Models\Inbox;
use App\Resolvers\Inboxes\InboxResolver;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Lock;
use Generator;

/**
 * Removes the caller from the inbox its policy found it in; it raises no event of its own.
 */
#[Atomic]
final readonly class LeaveInboxHandler implements CommandHandler
{
    /**
     * @param  InboxResolver<Inbox>  $inbox
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Bind, Lock]
        private InboxResolver $inbox,

    ) {}

    /**
     * @return Generator<int, RemoveInboxMembersCommand, mixed, void>
     */
    public function handle(LeaveInboxCommand $command): Generator
    {
        $inbox = $this->inbox->resolve();

        $caller = $command->actor();

        yield new RemoveInboxMembersCommand($inbox->id, [$caller]);
    }
}
