<?php

declare(strict_types=1);

namespace Domain\Chat\Resources;

use App\Engine\Attributes\Generated;
use App\Engine\Data\Attributes\RelatedResourceOf;
use App\Engine\Data\JournalResource;
use App\Engine\Options\Option;
use App\Http\Pages\Contracts\CreatedNotice;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Core\Inboxes\Resources\InboxResource;
use Illuminate\Support\Carbon;
use Override;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * A record docked in a chat, as it is sent out.
 */
#[Generated('resource-shapes')]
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
     * @param  Option<string>  $closedAt
     * @param  int  $version
     * @param  Carbon  $createdAt
     * @param  Carbon  $updatedAt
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
        public readonly Option $closedAt,
        public readonly int $version,
        public readonly Carbon $createdAt,
        public readonly Carbon $updatedAt,
        #[RelatedResourceOf(Inbox::class)]
        public readonly Option $inbox,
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
