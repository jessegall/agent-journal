<?php

declare(strict_types=1);

namespace App\Inboxes\Commands\RecordInboxMemberSet;

use App\Bus\Contracts\CommandHandler;
use App\Inboxes\Dtos\InboxMemberGroup;
use App\Inboxes\Models\Inbox;
use App\Inboxes\Models\InboxMemberSet;
use App\Resolvers\Inboxes\InboxMemberResolver;
use App\Resolvers\Inboxes\InboxMemberSetResolver;
use App\Resolvers\Inboxes\InboxResolver;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Resolver;

/**
 * Forgets the member set the inbox was found by and records the set of its members now, unless another inbox is
 * already found by that set; an inbox left empty is found by none.
 */
final readonly class RecordInboxMemberSetHandler implements CommandHandler
{
    /**
     * @param  InboxResolver<Inbox>  $inbox
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Bind, Lock]
        private InboxResolver $inbox,

        #[Resolver]
        private InboxMemberSetResolver $set,

        #[Resolver]
        private InboxMemberResolver $member,

    ) {}

    public function handle(RecordInboxMemberSetCommand $command): void
    {
        $inbox = $this->inbox->resolve();
        $address = $this->set->forInbox($inbox->id)->optional()->resolve();
        $address->forAll(static fn (InboxMemberSet $set) => $set->detach());
        $actors = $this->member->activeActorsFor($inbox->id)->resolve();

        if ($actors === []) {
            return;
        }

        $key = InboxMemberGroup::of($actors)->key();

        if (! $this->set->isHeld($key)->resolve()) {
            InboxMemberSet::create($key, $inbox);
        }
    }
}
