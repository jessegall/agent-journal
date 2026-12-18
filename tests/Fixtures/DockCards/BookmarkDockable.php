<?php

declare(strict_types=1);

namespace Tests\Fixtures\DockCards;

use App\Engine\Records\RecordReference;
use Domain\Chat\Docking\Concerns\DocksAtOnce;
use Domain\Chat\Docking\Contracts\Dockable;
use Override;

/**
 * A bookmark as a card in a chat, docked by a domain Chat does not know.
 */
final readonly class BookmarkDockable implements Dockable
{
    use DocksAtOnce;

    public function __construct(private string $bookmarkId) {}

    #[Override]
    public function record(): RecordReference
    {
        return RecordReference::to(Bookmark::class, $this->bookmarkId);
    }

    #[Override]
    public function isWaiting(): bool
    {
        return false;
    }
}
