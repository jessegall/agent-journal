<?php

declare(strict_types=1);

namespace Domain\Chat\Support\Docking;

use App\Projects\Contracts\ProjectOwned;
use App\Projects\Data\ProjectOwner;
use App\Records\Contracts\RecordRepository;
use App\Records\Exceptions\RecordUnavailable;
use App\Records\Pages\Data\RecordCard;
use App\Support\RecordIdentity;
use Domain\Chat\Contracts\Docking\Dockable\CardContext;
use Domain\Chat\Contracts\Docking\Dockable\Dockable;
use Domain\Chat\Contracts\Docking\Dockable\DockableProvider;
use Domain\Chat\Data\DockDefinition;
use Domain\Chat\Exceptions\DockSourceUnavailable;
use Domain\Chat\Support\Cards\ComposedCard;

/**
 * Reads records with no card of their own through their record provider: one the actor may read for docking, and the
 * visible ones of a batch, each docked as its link card.
 */
final readonly class LinkCardDockableProvider implements DockableProvider
{
    public function __construct(private RecordRepository $records, private DeclaredPageRoutes $pages) {}

    public function requireReadable(DockDefinition $definition, string $id): Dockable
    {
        $identity = new RecordIdentity($definition->type, $id);

        try {
            $this->records->requireReadable($identity);

            return $this->dockableOf($this->records->card($identity));
        } catch (RecordUnavailable $unavailable) {
            throw DockSourceUnavailable::unreadable($definition->type, $id, $unavailable);
        }
    }

    /**
     * The project of the linked record, or Global for a Global record and one no project owns.
     */
    public function ownerOf(DockDefinition $definition, string $id): ProjectOwner
    {
        try {
            $record = $this->records->requireReadable(new RecordIdentity($definition->type, $id));
        } catch (RecordUnavailable $unavailable) {
            throw DockSourceUnavailable::unreadable($definition->type, $id, $unavailable);
        }

        if ($record instanceof ProjectOwned) {
            return $record->projectOwner();
        }

        return ProjectOwner::global();
    }

    public function cardsFor(DockDefinition $definition, array $ids, CardContext $context): array
    {
        $identities = array_map(fn (string $id) => new RecordIdentity($definition->type, $id), $ids);

        $cards = [];

        foreach ($this->records->visibleCards($identities) as $record) {
            $dockable = $this->dockableOf($record);
            $cards[] = new ComposedCard($dockable->identifyFor($definition), $dockable->composeDockCard($context));
        }

        return $cards;
    }

    private function dockableOf(RecordCard $record): LinkCardDockable
    {
        return new LinkCardDockable($record, $this->pages->destinationOf($record->route)->getOrElse(null));
    }
}
