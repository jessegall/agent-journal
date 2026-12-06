<?php

declare(strict_types=1);

namespace Domain\Chat\Support\Docking;

use App\Http\Navigation\Enums\Icon;
use App\Projects\Dtos\ProjectOwner;
use App\Records\Contracts\RecordSummaryRegistry as RecordSummaryRegistryContract;
use App\Records\Dtos\RecordSummary;
use App\Records\Exceptions\RecordUnavailable;
use Domain\Chat\Contracts\Docking\CardContext;
use Domain\Chat\Contracts\Docking\Dockable;
use Domain\Chat\Contracts\Docking\DockableProvider;
use Domain\Chat\Dtos\DockDefinition;
use Domain\Chat\Exceptions\DockSourceUnavailable;
use Domain\Chat\Support\Cards\ComposedCard;

/**
 * Reads the records whose owner summarizes them through that owner's summary provider: one the actor may read for
 * docking, its project, and the visible ones of a batch, each docked as its summary.
 */
final readonly class SummaryDockableProvider implements DockableProvider
{
    public function __construct(private RecordSummaryRegistryContract $summaries) {}

    public function requireReadable(DockDefinition $definition, string $id): Dockable
    {
        try {
            $provider = $this->summaries->providerOf($definition->type);

            return new SummaryDockable($provider->requireReadable($id), $provider->icon());
        } catch (RecordUnavailable $unavailable) {
            throw DockSourceUnavailable::unreadable($definition->type, $id, $unavailable);
        }
    }

    public function ownerOf(DockDefinition $definition, string $id): ProjectOwner
    {
        try {
            return $this->summaries->providerOf($definition->type)->ownerOf($id);
        } catch (RecordUnavailable $unavailable) {
            throw DockSourceUnavailable::unreadable($definition->type, $id, $unavailable);
        }
    }

    public function cardsFor(DockDefinition $definition, array $ids, CardContext $context): array
    {
        $provider = $this->summaries->providerOf($definition->type);
        $visibleSummaries = $provider->visibleSummaries($ids);
        $icon = $provider->icon();

        return array_map(
            fn (RecordSummary $summary): ComposedCard => self::cardOf($definition, $context, $icon, $summary),
            $visibleSummaries,
        );
    }

    private static function cardOf(DockDefinition $definition, CardContext $context, Icon $icon, RecordSummary $summary): ComposedCard
    {
        $dockable = new SummaryDockable($summary, $icon);

        return new ComposedCard($dockable->identifyFor($definition), $dockable->composeDockCard($context));
    }
}
