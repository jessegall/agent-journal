<?php

declare(strict_types=1);

namespace Domain\Chat\Listeners;

use App\Engine\Actors\ActorResolver;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use Domain\Chat\Commands\DockRecord\DockRecordCommand;
use Domain\Chat\Docking\DockableProjectFolder;
use Domain\Core\Inboxes\InboxesApi;
use Domain\Projects\Events\ProjectCheckoutCreated;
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
        $dockable = new DockableProjectFolder($created->checkoutId);
        $agent = $this->actors->actorOf($created->actorId);

        foreach ($this->inboxes->forActor($agent) as $inbox) {
            $this->commands->dispatch(new DockRecordCommand($inbox->id, $dockable));
        }
    }
}
