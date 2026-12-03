<?php

declare(strict_types=1);

namespace Domain\Documents\Listeners;

use App\Bus\Attributes\Listeners\InCommandTransaction;
use App\Bus\Contracts\Events\Listener;
use App\States\Contracts\StateBuilder;
use App\States\Contracts\Work\AgentStacks;
use Domain\Documents\Events\DocumentOpened;
use Domain\Documents\Support\States\StartPayloads\DocumentEditStart;

/**
 * Puts an agent's newly opened draft on its running stacks in the open's transaction; a same-author open that returns
 * the existing draft opens nothing new, and a user's draft keeps no state.
 */
#[InCommandTransaction]
final readonly class EnsureEditDocumentState implements Listener
{
    public function __construct(private AgentStacks $stacks, private StateBuilder $states) {}

    public function handle(DocumentOpened $event): void
    {
        if ($event->author->isAgent()) {
            $state = $this->states->make(new DocumentEditStart($event->draftId, $event->number, $event->version));

            $this->stacks->pushFor(
                $event->author,
                $state,
            );
        }
    }
}
