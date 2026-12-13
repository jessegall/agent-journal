<?php

declare(strict_types=1);

namespace Domain\Chat\Listeners;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Records\RecordReference;
use Domain\Chat\Commands\OfferDockItem\OfferDockItemCommand;
use Domain\Chat\Data\OfferDockItemData;
use Domain\Core\Agents\CurrentInbox;
use Domain\Projects\Events\ProjectCreated;
use Domain\Projects\Models\Project;
use Domain\Projects\ProjectsDomain;

/**
 * Docks a new project in the chat the agent that made it works in.
 */
#[RequiresOptionalDomain(ProjectsDomain::class)]
final readonly class DockProject
{
    public function __construct(private CommandBus $commands, private CurrentInbox $currentInbox) {}

    /**
     * Offers the project to the dock of the agent's chat; nothing for a maker that works in no chat.
     */
    public function handle(ProjectCreated $created): void
    {
        $record = RecordReference::to(Project::class, $created->projectId)->toText();
        $data = OfferDockItemData::from(['record' => $record]);

        foreach ($this->currentInbox->id() as $inboxId) {
            $this->commands->dispatch(new OfferDockItemCommand($inboxId, $data));
        }
    }
}
