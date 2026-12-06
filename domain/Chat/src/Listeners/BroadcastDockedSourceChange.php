<?php

declare(strict_types=1);

namespace Domain\Chat\Listeners;

use App\Bus\Contracts\Events\Listener;
use App\Http\Navigation\Contracts\ClientUpdate;
use App\Records\Contracts\RecordChanged;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Resolve;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\Scopes\PredicateScope;
use Domain\Chat\Events\DockedSourceChanged;
use Domain\Chat\Models\Chat;
use Domain\Chat\Resolvers\ChatResolver;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Database\Eloquent\Collection;

// ----------[ Resolver Scopes ]----------

#[Scoped(Chat::class, new PredicateScope('dockingRecord', new Bind('recordType'), new Bind('recordId')))]

/**
 * Turns a committed change of a docked source into a change of each chat docking it, so the docks showing it read
 * its card again; a source docked nowhere changes no page, and a fact that changes pages anyway is left as it is.
 */
final readonly class BroadcastDockedSourceChange implements Listener
{
    /**
     * @param  ChatResolver<Collection<int, Chat>>  $chats
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolve(Resolve::COLLECTION)]
        private ChatResolver $chats,

        // ----------[ Dependencies ]----------

        private Dispatcher $events,

    ) {}

    public function handle(RecordChanged $fact): void
    {
        if ($fact instanceof ClientUpdate) {
            return;
        }

        foreach ($this->chats->resolve() as $chat) {
            $this->events->dispatch(new DockedSourceChanged($chat->id));
        }
    }
}
