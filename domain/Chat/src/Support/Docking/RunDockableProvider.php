<?php

declare(strict_types=1);

namespace Domain\Chat\Support\Docking;

use App\Models\Runs\ProcessRun;
use App\Projects\Data\ProjectOwner;
use Domain\Chat\Contracts\Docking\CardContext;
use Domain\Chat\Contracts\Docking\Dockable;
use Domain\Chat\Contracts\Docking\DockableProvider;
use Domain\Chat\Data\DockDefinition;
use Domain\Chat\Exceptions\DockSourceUnavailable;
use Domain\Chat\Support\Cards\ComposedCard;

/**
 * Reads process runs to dock through the actor-scoped query alone: a run belongs to the actor that started it, so
 * another actor's run is not found, and inbox membership grants nothing. Parts load with the batch.
 */
final readonly class RunDockableProvider implements DockableProvider
{
    /**
     * The type a run docks under.
     */
    public const string DOCK_TYPE = 'process.run';

    public function requireReadable(DockDefinition $definition, string $id): Dockable
    {
        $run = ProcessRun::query()
            ->withAllParts()
            ->whereKey($id)
            ->firstOr(DockSourceUnavailable::throwing()->of($definition->type, $id));

        return new DockedRun($run);
    }

    public function ownerOf(DockDefinition $definition, string $id): ProjectOwner
    {
        $processRun = ProcessRun::query()
            ->whereKey($id)
            ->firstOr(DockSourceUnavailable::throwing()->of($definition->type, $id));

        return $processRun->projectOwner();
    }

    public function cardsFor(DockDefinition $definition, array $ids, CardContext $context): array
    {
        $cards = [];

        foreach (ProcessRun::query()->withAllParts()->whereKey($ids)->get() as $run) {
            $docked = new DockedRun($run);
            $cards[] = new ComposedCard($docked->identifyFor($definition), $docked->composeDockCard($context));
        }

        return $cards;
    }
}
