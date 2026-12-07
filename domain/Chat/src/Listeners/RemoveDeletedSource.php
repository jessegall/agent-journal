<?php

declare(strict_types=1);

namespace Domain\Chat\Listeners;

use App\Bus\Attributes\Listeners\InCommandTransaction;
use App\Bus\Contracts\Events\Listener;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Resolve;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\Scopes\PredicateScope;
use Domain\Chat\Contracts\RecordDeleted;
use Domain\Chat\Models\Chat;
use Domain\Chat\Models\DockEntry;
use Domain\Chat\Resolvers\ChatResolver;
use Domain\Chat\Support\Cards\DockIdentity;
use Illuminate\Database\Eloquent\Collection;

// ----------[ Scopes ]----------

#[Scoped(Chat::class, new PredicateScope('dockingRecord', new Bind('recordType'), new Bind('recordId')))]

// ----------[ Attributes ]----------

#[InCommandTransaction]

/**
 * A deleted source leaves every chat it was docked in.
 */
final readonly class RemoveDeletedSource implements Listener
{
    /**
     * @param  ChatResolver<Collection<int, Chat>>  $chats
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolve(Resolve::COLLECTION), Lock]
        private ChatResolver $chats,

    ) {}

    public function handle(RecordDeleted $fact): void
    {
        $source = new DockIdentity($fact->recordType(), $fact->recordId());

        foreach ($this->chats->resolve() as $chat) {
            $chat->dockEntryOf($source)->forAll(static fn (DockEntry $entry) => $entry->remove());
        }
    }
}
