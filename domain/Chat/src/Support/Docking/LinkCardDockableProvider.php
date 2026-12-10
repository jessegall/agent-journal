<?php

declare(strict_types=1);

namespace Domain\Chat\Support\Docking;

use App\Inboxes\Models\Inbox;
use App\Inboxes\Resources\InboxResource;
use App\Deprecated\Records\Contracts\RecordRegistry;
use App\Deprecated\Records\Exceptions\RecordUnavailable;
use App\Deprecated\Records\Pages\Data\RecordCard;
use App\Deprecated\Support\Data\RecordIdentity;
use App\Deprecated\Support\IdList;
use Domain\Chat\Contracts\Docking\CardContext;
use Domain\Chat\Contracts\Docking\Dockable;
use Domain\Chat\Contracts\Docking\DockableProvider;
use Domain\Chat\Dtos\DockDefinition;
use Domain\Chat\Exceptions\DockSourceUnavailable;
use Domain\Chat\Support\Cards\ComposedCard;

/**
 * Reads records with no card of their own through their record provider: one the actor may read for docking, and the
 * visible ones of a batch, each docked as its link card.
 *
 * @deprecated
 */
final readonly class LinkCardDockableProvider implements DockableProvider
{
    public function __construct(private RecordRegistry $records, private DeclaredPageRouteMatcher $pages) {}

    public function requireReadable(DockDefinition $definition, InboxResource $inbox, string $id): Dockable
    {
        $identity = new RecordIdentity($definition->type, $id);

        try {
            $this->records->requireReadable($identity);

            return $this->dockableOf($this->records->card($identity));
        } catch (RecordUnavailable $unavailable) {
            throw DockSourceUnavailable::unreadable($definition->type, $id, $unavailable);
        }
    }

    public function cardsFor(
        DockDefinition $definition,
        Inbox $inbox,
        CardContext $context,
        array|string ...$ids,
    ): array {
        $flatIds = IdList::flatten($ids);

        $identities = array_map(fn (string $id) => new RecordIdentity($definition->type, $id), $flatIds);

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
