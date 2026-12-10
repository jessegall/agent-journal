<?php

declare(strict_types=1);

namespace Domain\Chat\Support\Docking;

use App\Deprecated\Processes\Models\ProcessRun;
use App\Deprecated\Support\IdList;
use App\Inboxes\Models\Inbox;
use App\Inboxes\Resources\InboxResource;
use Domain\Chat\Contracts\Docking\CardContext;
use Domain\Chat\Contracts\Docking\Dockable;
use Domain\Chat\Contracts\Docking\DockableProvider;
use Domain\Chat\Dtos\DockDefinition;
use Domain\Chat\Exceptions\DockSourceUnavailable;
use Domain\Chat\Support\Cards\ComposedCard;
use Domain\Chat\Support\VisibleRunSource;

/**
 * Reads the process runs to dock that the viewer may see, with the last lines each printed; a run docks under its
 * own record type, so its chat mark reads the same card.
 *
 * @deprecated
 */
final readonly class RunDockableProvider implements DockableProvider
{
    public function __construct(private VisibleRunSource $runs) {}

    public function requireReadable(DockDefinition $definition, InboxResource $inbox, string $id): Dockable
    {
        $run = $this->runOf($definition, $id);

        return new DockedRun($run);
    }

    public function cardsFor(
        DockDefinition $definition,
        Inbox $inbox,
        CardContext $context,
        array|string ...$ids,
    ): array {
        $flatIds = IdList::flatten($ids);

        $cards = [];

        foreach ($this->runs->among($flatIds) as $run) {
            $docked = new DockedRun($run);
            $cards[] = new ComposedCard($docked->identifyFor($definition), $docked->composeDockCard($context));
        }

        return $cards;
    }

    private function runOf(DockDefinition $definition, string $id): ProcessRun
    {
        $runs = $this->runs->among($id);

        return $runs[0] ?? throw DockSourceUnavailable::of($definition->type, $id);
    }
}
