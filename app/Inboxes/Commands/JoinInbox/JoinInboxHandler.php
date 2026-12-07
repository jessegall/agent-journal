<?php

declare(strict_types=1);

namespace App\Inboxes\Commands\JoinInbox;

use App\Bus\Attributes\Atomic;
use App\Bus\Contracts\CommandHandler;
use App\Inboxes\Commands\RecordInboxMemberSet\RecordInboxMemberSetCommand;
use App\Inboxes\Models\Inbox;
use App\Resolvers\Inboxes\InboxResolver;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Load;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Time\Contracts\ServerClock;
use Generator;

/**
 * Attaches the actor to the inbox, unless it is a member already, and records the set of members it has now.
 */
#[Atomic]
final readonly class JoinInboxHandler implements CommandHandler
{
    /**
     * @param  InboxResolver<Inbox>  $inbox
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Bind, Lock, Load('activeMembers')]
        private InboxResolver $inbox,

        // ----------[ Dependencies ]----------

        private ServerClock $clock,

    ) {}

    /**
     * @return Generator<int, RecordInboxMemberSetCommand, mixed, void>
     */
    public function handle(JoinInboxCommand $command): Generator
    {
        $inbox = $this->inbox->resolve();
        $inbox->assertChangeableBy($command->actor());

        if ($inbox->activeMemberOf($command->actor)->isEmpty()) {
            $inbox->createInboxMember($command->actor, $this->clock->now());
        }

        yield new RecordInboxMemberSetCommand($inbox->id);
    }
}
