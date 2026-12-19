<?php

declare(strict_types=1);

namespace Tests\Fixtures\DockCards;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Enums\Icon;
use App\Http\Data\ReaderStateData;
use App\Http\Enums\StateTone;
use Domain\Chat\ChatDomain;
use Domain\Chat\Data\RecordCardData;
use Domain\Chat\Enums\RecordCardStatus;

/**
 * What the card of a bookmark shows.
 */
#[RequiresOptionalDomain(ChatDomain::class)]
final class BookmarkCardData extends RecordCardData
{
    /**
     * The card of the bookmark.
     */
    public static function fromBookmark(Bookmark $bookmark): self
    {
        $badge = ReaderStateData::from([
            'label' => 'Kept',
            'tone' => StateTone::Good,
        ]);

        $href = "/bookmarks/{$bookmark->id}";

        return new self('Bookmark', $bookmark->title, Icon::Book, $badge, RecordCardStatus::Open, $href);
    }
}
