<?php

declare(strict_types=1);

namespace App\Inboxes\Commands\RemoveInboxMembers;

use App\Actors\ActorReference;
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
 * Detaches each of the actors from the inbox and records the set of members left; an actor that is no
 * member is passed over.
 */
#[Atomic]
final readonly class RemoveInboxMembersHandler implements CommandHandler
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
    public function handle(RemoveInboxMembersCommand $command): Generator
    {
        $inbox = $this->inbox->resolve();
        $inbox->assertChangeableBy($command->actor());

        foreach ($command->actors as $actor) {
            $this->leave($inbox, $actor);
        }

        yield new RecordInboxMemberSetCommand($inbox->id);
    }

    /**
     * Ends the actor's membership of the inbox, when it has one.
     */
    private function leave(Inbox $inbox, ActorReference $actor): void
    {
        $member = $inbox->activeMemberOf($actor);

        if ($member->isDefined()) {
            $member->get()->leave($this->clock->now());
        }
    }
}
