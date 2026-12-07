<?php

declare(strict_types=1);

namespace App\Inboxes\Commands\HandOverInbox;

use App\Bus\Attributes\Atomic;
use App\Bus\Contracts\CommandHandler;
use App\Inboxes\Commands\JoinInbox\JoinInboxCommand;
use App\Inboxes\Commands\RemoveInboxMembers\RemoveInboxMembersCommand;
use App\Inboxes\Models\Inbox;
use App\Resolvers\Inboxes\InboxResolver;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Load;
use App\Support\Resolver\Attributes\Lock;
use Generator;

/**
 * Runs the join and the leave; it raises no event of its own.
 */
#[Atomic]
final readonly class HandOverInboxHandler implements CommandHandler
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
     * @return Generator<int, JoinInboxCommand|RemoveInboxMembersCommand, null, void>
     */
    public function handle(HandOverInboxCommand $command): Generator
    {
        $caller = $command->actor();
        $this->inbox->resolve()->assertChangeableBy($caller);

        yield new JoinInboxCommand($command->inboxId, $command->to);
        yield new RemoveInboxMembersCommand($command->inboxId, [$command->from]);
    }
}
