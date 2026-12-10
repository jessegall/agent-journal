<?php

declare(strict_types=1);

namespace Domain\Chat\Contracts\Docking;

use App\Inboxes\Models\Inbox;
use App\Inboxes\Resources\InboxResource;
use Domain\Chat\Dtos\DockDefinition;
use Domain\Chat\Exceptions\DockSourceUnavailable;
use Domain\Chat\Support\Cards\ComposedCard;

/**
 * Reads the sources of one dockable type for the current actor: one source to dock, refused alike when it is missing
 * or unreadable, and the cards of a batch of docked ones.
 *
 * @deprecated
 */
interface DockableProvider
{
    /**
     * The source docked in the inbox, which may read it through the inbox's members.
     *
     * @throws DockSourceUnavailable
     */
    public function requireReadable(DockDefinition $definition, InboxResource $inbox, string $id): Dockable;

    /**
     * The card of each source docked in the inbox that the viewer may read; one it may not read has none.
     *
     * @param  string|list<string>  ...$ids
     * @return list<ComposedCard>
     */
    public function cardsFor(
        DockDefinition $definition,
        Inbox $inbox,
        CardContext $context,
        array|string ...$ids,
    ): array;
}
