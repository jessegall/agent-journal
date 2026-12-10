<?php

declare(strict_types=1);

namespace Domain\Chat\Support\Docking;

use App\Inboxes\Models\Inbox;
use App\Inboxes\Resources\InboxResource;
use App\Deprecated\Support\IdList;
use Domain\Chat\Contracts\Docking\CardContext;
use Domain\Chat\Contracts\Docking\Dockable;
use Domain\Chat\Contracts\Docking\DockableProvider;
use Domain\Chat\Dtos\DockDefinition;
use Domain\Chat\Exceptions\DockSourceUnavailable;
use Domain\Chat\Models\ActivityMark;
use Domain\Chat\Models\Chat;
use Domain\Chat\Resolvers\ChatResolver;
use Domain\Chat\Support\Cards\ComposedCard;
use Domain\Chat\Support\Marks\MarkContent;

/**
 * Reads the activity marks an agent's chat shows.
 *
 * @deprecated
 */
final readonly class ActivityMarkDockableProvider implements DockableProvider
{
    public function __construct(private MarkContent $contents) {}

    public function requireReadable(DockDefinition $definition, InboxResource $inbox, string $id): Dockable
    {
        $chat = ChatResolver::one($inbox->id)->resolve();

        return new DockedActivityMark($this->markOf($definition, $chat, $id), $this->contents);
    }

    public function cardsFor(
        DockDefinition $definition,
        Inbox $inbox,
        CardContext $context,
        array|string ...$ids,
    ): array {
        $flatIds = IdList::flatten($ids);

        $chat = ChatResolver::one($inbox->id)->resolve();

        $cards = [];

        foreach ($chat->getActivityMarks($flatIds) as $mark) {
            $docked = new DockedActivityMark($mark, $this->contents);
            $cards[] = new ComposedCard($docked->identifyFor($definition), $docked->composeDockCard($context));
        }

        return $cards;
    }

    /**
     * @throws DockSourceUnavailable when the chat has no such mark
     */
    private function markOf(DockDefinition $definition, Chat $chat, string $id): ActivityMark
    {
        $unavailable = DockSourceUnavailable::of($definition->type, $id);

        return $chat->activityMarkOf($id)->getOrThrow($unavailable);
    }
}
