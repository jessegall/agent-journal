<?php

declare(strict_types=1);

namespace App\Inboxes\Commands\LeaveInbox;

use App\Bus\Attributes\AtomicChildren;
use App\Bus\Contracts\CommandHandler;
use App\Inboxes\Commands\RecordInboxMemberSet\RecordInboxMemberSetCommand;
use App\Inboxes\Models\Inbox;
use App\Inboxes\Models\InboxMember;
use App\Resolvers\Inboxes\InboxMemberResolver;
use App\Resolvers\Inboxes\InboxResolver;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Resolver;
use App\Support\Time\Contracts\ServerClock;
use Generator;

/**
 * Detaches each of the actors from the inbox and records the set of members left; an actor that is no
 * member is passed over.
 */
#[AtomicChildren('The set an inbox is found by changes with its members.')]
final readonly class LeaveInboxHandler implements CommandHandler
{
    /**
     * @param  InboxResolver<Inbox>  $inbox
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Bind, Lock]
        private InboxResolver $inbox,

        #[Resolver]
        private InboxMemberResolver $member,

        // ----------[ Dependencies ]----------

        private ServerClock $clock,

    ) {}

    /**
     * @return Generator<int, RecordInboxMemberSetCommand, mixed, void>
     */
    public function handle(LeaveInboxCommand $command): Generator
    {
        $this->inbox->resolve();

        foreach ($command->actors as $actor) {
            $found = $this->member->activeFor($command->inboxId, $actor)->optional()->resolve();
            $found->forAll(fn (InboxMember $member) => $member->leave($this->clock->now()));
        }

        yield new RecordInboxMemberSetCommand($command->inboxId);
    }
}
