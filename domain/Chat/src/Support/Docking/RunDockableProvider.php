<?php

declare(strict_types=1);

namespace Domain\Chat\Support\Docking;

use App\Processes\Models\ProcessRun;
use App\Projects\Dtos\ProjectOwner;
use Domain\Chat\Contracts\Docking\CardContext;
use Domain\Chat\Contracts\Docking\Dockable;
use Domain\Chat\Contracts\Docking\DockableProvider;
use Domain\Chat\Dtos\DockDefinition;
use Domain\Chat\Exceptions\DockSourceUnavailable;
use Domain\Chat\Support\Cards\ComposedCard;
use Domain\Chat\Support\VisibleRunQuery;

/**
 * Reads the process runs to dock that the viewer may see, with the last lines each printed; a run docks under its
 * own record type, so its chat mark reads the same card.
 */
final readonly class RunDockableProvider implements DockableProvider
{
    public function __construct(private VisibleRunQuery $runs) {}

    public function requireReadable(DockDefinition $definition, string $id): Dockable
    {
        $run = $this->runOf($definition, $id);

        return new DockedRun($run);
    }

    public function ownerOf(DockDefinition $definition, string $id): ProjectOwner
    {
        return $this->runOf($definition, $id)->projectOwner();
    }

    public function cardsFor(DockDefinition $definition, array $ids, CardContext $context): array
    {
        $cards = [];

        foreach ($this->runs->among($ids) as $run) {
            $docked = new DockedRun($run);
            $cards[] = new ComposedCard($docked->identifyFor($definition), $docked->composeDockCard($context));
        }

        return $cards;
    }

    private function runOf(DockDefinition $definition, string $id): ProcessRun
    {
        $runs = $this->runs->among([$id]);

        return $runs[0] ?? throw DockSourceUnavailable::of($definition->type, $id);
    }
}
