<?php

declare(strict_types=1);

namespace Domain\Chat\Listeners;

use App\Engine\Actors\ActorResolver;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Records\RecordReference;
use Domain\Chat\Commands\OfferDockItem\OfferDockItemCommand;
use Domain\Chat\Data\OfferDockItemData;
use Domain\Core\Inboxes\InboxesApi;
use Domain\Projects\Events\ProjectCheckoutCreated;
use Domain\Projects\Models\ProjectCheckout;
use Domain\Projects\ProjectsDomain;

/**
 * Docks an agent's new folder in every chat the agent is in, so the chat shows it being prepared.
 */
#[RequiresOptionalDomain(ProjectsDomain::class)]
final readonly class DockProjectCheckout
{
    public function __construct(private CommandBus $commands, private ActorResolver $actors, private InboxesApi $inboxes) {}

    /**
     * Offers the folder to the dock of each chat of its agent.
     */
    public function handle(ProjectCheckoutCreated $created): void
    {
        $record = RecordReference::to(ProjectCheckout::class, $created->checkoutId)->toText();
        $data = OfferDockItemData::from(['record' => $record]);
        $agent = $this->actors->actorOf($created->actorId);

        foreach ($this->inboxes->forActor($agent) as $inbox) {
            $this->commands->dispatch(new OfferDockItemCommand($inbox->id, $data));
        }
    }
}
