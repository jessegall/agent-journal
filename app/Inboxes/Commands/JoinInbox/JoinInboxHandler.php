<?php

declare(strict_types=1);

namespace App\Inboxes\Commands\JoinInbox;

use App\Bus\Contracts\CommandHandler;
use App\Inboxes\InboxMembershipService;
use App\Inboxes\Models\InboxMember;
use App\Resolvers\Inboxes\InboxMemberResolver;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\Contracts\OptionResolver;
use App\Support\Resolver\Scopes\ActorScope;
use App\Support\Resolver\Scopes\EntryValue;
use App\Support\Resolver\Scopes\InboxScope;
use App\Support\Time\Contracts\ServerClock;

/**
 * Attaches the actor to the inbox and moves the inbox's address to its new member set.
 */
final readonly class JoinInboxHandler implements CommandHandler
{
    /**
     * @param  InboxMemberResolver<mixed> & OptionResolver<InboxMember>  $membership
     */
    public function __construct(
        private ServerClock $clock,
        private InboxMembershipService $addresses,
        #[Scoped([new ActorScope(new EntryValue('command.actor')), new InboxScope(new EntryValue('command.inboxId'))])]
        private InboxMemberResolver&OptionResolver $membership,
    ) {}

    public function handle(JoinInboxCommand $command): void
    {
        $this->addresses->changeMembers(
            $command->inboxId,
            fn () => $this->attach($command),
        );
    }

    /**
     * Attaches the actor to the inbox; an actor already attached stays as it is.
     */
    private function attach(JoinInboxCommand $command): void
    {
        if ($this->membership->active()->exists()) {
            return;
        }

        InboxMember::create($command->inboxId, $command->actor, $this->clock->now());
    }
}
