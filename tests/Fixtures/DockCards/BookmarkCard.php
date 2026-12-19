<?php

declare(strict_types=1);

namespace Tests\Fixtures\DockCards;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Records\Attributes\ReloadSignal;
use Domain\Chat\ChatDomain;
use Domain\Chat\Contracts\RecordCard;
use Override;

/**
 * The card of a bookmark: a domain's own card, which the chat draws without knowing the domain.
 */
#[ReloadSignal(BookmarkEvent::class)]
#[RequiresOptionalDomain(ChatDomain::class)]
final readonly class BookmarkCard extends RecordCard
{
    #[Override]
    public static function recordClass(): string
    {
        return Bookmark::class;
    }

    #[Override]
    protected function cardDataClass(): string
    {
        return BookmarkCardData::class;
    }
}
