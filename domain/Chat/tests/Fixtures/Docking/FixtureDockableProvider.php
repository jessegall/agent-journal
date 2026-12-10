<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Fixtures\Docking;

use App\Inboxes\Models\Inbox;
use App\Inboxes\Resources\InboxResource;
use App\Deprecated\Support\IdList;
use Domain\Chat\Contracts\Docking\CardContext;
use Domain\Chat\Contracts\Docking\Dockable;
use Domain\Chat\Contracts\Docking\DockableProvider;
use Domain\Chat\Dtos\DockDefinition;
use Domain\Chat\Support\Cards\ComposedCard;

/**
 * Reads fixture sources: every id exists and every viewer may read it.
 */
final readonly class FixtureDockableProvider implements DockableProvider
{
    public function requireReadable(DockDefinition $definition, InboxResource $inbox, string $id): Dockable
    {
        return new FixtureDockable($id);
    }

    public function cardsFor(DockDefinition $definition, Inbox $inbox, CardContext $context, array|string ...$ids): array
    {
        $flatIds = IdList::flatten($ids);

        $cards = [];

        foreach ($flatIds as $id) {
            $source = new FixtureDockable($id);
            $cards[] = new ComposedCard($source->identifyFor($definition), $source->composeDockCard($context));
        }

        return $cards;
    }
}
