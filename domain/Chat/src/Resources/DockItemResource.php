<?php

declare(strict_types=1);

namespace Domain\Chat\Resources;

use App\Engine\Data\JournalResource;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Http\Pages\Contracts\CreatedNotice;
use Domain\Core\Inboxes\Resources\InboxResource;
use Illuminate\Support\Carbon;
use Override;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * A record docked in a chat, as it is sent out.
 */
#[MapInputName(SnakeCaseMapper::class)]
final class DockItemResource extends JournalResource implements CreatedNotice
{
    /**
     * @param  string  $id
     * @param  string  $inboxId
     * @param  string  $record
     * @param  bool  $isPinned
     * @param  bool  $isWaiting
     * @param  Carbon  $shownAt
     * @param  int  $version
     * @param  Carbon  $createdAt
     * @param  Carbon  $updatedAt
     * @param  Option<string>  $closedAt
     * @param  Option<InboxResource>  $inbox
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Ulid]
        public readonly string $inboxId,
        public readonly string $record,
        public readonly bool $isPinned,
        public readonly bool $isWaiting,
        public readonly Carbon $shownAt,
        public readonly int $version,
        public readonly Carbon $createdAt,
        public readonly Carbon $updatedAt,
        public readonly Option $closedAt = new None(),
        public readonly Option $inbox = new None(),
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function createdNotice(): string
    {
        return __('chat.dock_item.created_notice');
    }
}
