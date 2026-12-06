<?php

declare(strict_types=1);

namespace App\Inboxes\Commands\JoinInbox;

use App\Bus\Attributes\AtomicChildren;
use App\Bus\Contracts\CommandHandler;
use App\Inboxes\Commands\MoveInboxAddress\MoveInboxAddressCommand;
use App\Inboxes\Models\Inbox;
use App\Inboxes\Models\InboxMember;
use App\Resolvers\Inboxes\InboxMemberResolver;
use App\Resolvers\Inboxes\InboxResolver;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Resolve;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\Scopes\ActorScope;
use App\Support\Resolver\Scopes\InboxScope;
use App\Support\Time\Contracts\ServerClock;
use Generator;
use PhpOption\Option;

// ----------[ Resolver Scopes ]----------

#[Scoped(InboxMember::class, [new ActorScope('actor'), new InboxScope()])]

// ----------[ Class ]----------

/**
 * Attaches the actor to the inbox, unless it is a member already, and moves the inbox's address to its members now.
 */

#[AtomicChildren('The inbox\'s address moves with its members.')]
final readonly class JoinInboxHandler implements CommandHandler
{
    /**
     * @param  InboxMemberResolver<Option<InboxMember>>  $member
     * @param  InboxResolver<Inbox>  $inbox
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Bind, Lock]
        private InboxResolver $inbox,

        #[Resolve(Resolve::OPTIONAL)]
        private InboxMemberResolver $member,

        // ----------[ Dependencies ]----------

        private ServerClock $clock,

    ) {}

    /**
     * @return Generator<int, MoveInboxAddressCommand, mixed, void>
     */
    public function handle(JoinInboxCommand $command): Generator
    {
        $inbox = $this->inbox->resolve();

        if (! $this->member->active()->exists()) {
            InboxMember::create($inbox->id, $command->actor, $this->clock->now());
        }

        yield new MoveInboxAddressCommand($inbox->id);
    }
}
