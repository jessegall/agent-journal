<?php

declare(strict_types=1);

namespace Tests\Fixtures\DockCards;

use App\Enums\Icon;
use App\Http\Data\RecordCardData;
use App\Http\Enums\RecordCardStatus;
use App\Http\Enums\StateTone;
use App\Http\Pages\Contracts\RecordCard;
use Override;

/**
 * The card of a bookmark: a domain's own card, which the chat draws without knowing the domain.
 */
final readonly class BookmarkCard implements RecordCard
{
    #[Override]
    public static function recordClass(): string
    {
        return Bookmark::class;
    }

    #[Override]
    public function cardsOf(array $recordIds): array
    {
        $cards = [];

        foreach (Bookmark::query()->findMany($recordIds) as $bookmark) {
            $cards[$bookmark->id] = RecordCardData::from([
                'label' => 'Bookmark',
                'title' => $bookmark->title,
                'icon' => Icon::Book,
                'badge' => ['label' => 'Kept', 'tone' => StateTone::Good],
                'status' => RecordCardStatus::Open,
                'href' => "/bookmarks/{$bookmark->id}",
            ]);
        }

        return $cards;
    }

    #[Override]
    public static function invalidatedBy(): array
    {
        return [
            BookmarkEvent::class,
        ];
    }

    #[Override]
    public function isWaiting(string $recordId): bool
    {
        return false;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function showsOnlyWhereMarked(): bool
    {
        return false;
    }
}
