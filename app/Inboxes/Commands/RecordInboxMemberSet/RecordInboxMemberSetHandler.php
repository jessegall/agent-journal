<?php

declare(strict_types=1);

namespace App\Inboxes\Commands\RecordInboxMemberSet;

use App\Bus\Contracts\CommandHandler;
use App\Inboxes\Dtos\InboxMemberGroup;
use App\Inboxes\Models\Inbox;
use App\Resolvers\Inboxes\InboxMemberSetResolver;
use App\Resolvers\Inboxes\InboxResolver;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Load;
use App\Support\Resolver\Attributes\Lock;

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

        #[Bind, Lock, Load('activeMembers', 'memberSet')]
        private InboxResolver $inbox,

    ) {}

    public function handle(RecordInboxMemberSetCommand $command): void
    {
        $inbox = $this->inbox->resolve();

        $inbox->memberSet?->detach();

        $actors = $inbox->activeActors();

        if (! $this->hasActors($actors)) {
            return;
        }

        $key = InboxMemberGroup::of($actors)->key();

        if (! InboxMemberSetResolver::option($key)->exists()) {
            $inbox->createInboxMemberSet($key);
        }
    }

    /** @phpstan-assert-if-true !array{} $actors */
    private function hasActors(mixed $actors): bool
    {
        return ! ($actors === []);
    }
}
