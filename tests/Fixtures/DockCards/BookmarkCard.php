<?php

declare(strict_types=1);

namespace Tests\Fixtures\DockCards;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Records\Attributes\ReloadSignal;
use Domain\Chat\Attributes\CardOf;
use Domain\Chat\ChatDomain;
use Domain\Chat\Contracts\RecordCard;
use Domain\Chat\Enums\RecordCardStatus;
use Illuminate\Support\Str;
use Override;

/**
 * The card of a bookmark: a domain's own card, which the chat draws without knowing the domain.
 */
#[ReloadSignal(BookmarkEvent::class)]
#[RequiresOptionalDomain(ChatDomain::class)]
#[CardOf(Bookmark::class, BookmarkCardData::class, isOfferedForDock: true)]
final readonly class BookmarkCard extends RecordCard
{
    #[Override]
    public function isWaiting(string $recordId): bool
    {
        return self::statusOf(Bookmark::query()->findOrFail($recordId))->is(RecordCardStatus::Waiting);
    }

    /**
     * How the card of the bookmark stands: a question waits for its answer, and one that starts with "Done" has ended.
     */
    public static function statusOf(Bookmark $bookmark): RecordCardStatus
    {
        return match (true) {
            Str::endsWith($bookmark->title, '?') => RecordCardStatus::Waiting,
            Str::startsWith($bookmark->title, 'Done') => RecordCardStatus::Ended,
            default => RecordCardStatus::Open,
        };
    }
}
