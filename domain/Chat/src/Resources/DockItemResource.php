<?php

declare(strict_types=1);

namespace Domain\Chat\Resources;

use App\Engine\Data\JournalResource;
use App\Http\Pages\Contracts\CreatedNotice;
use Domain\Chat\Models\DockItem;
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
    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Ulid]
        public readonly string $inboxId,
        public readonly string $record,
        public readonly bool $isPinned,
        public readonly bool $isWaiting,
        public readonly int $version,
        public readonly string $inboxLabel,
    ) {}

    /**
     * The docked item, with the label of its chat.
     */
    public static function fromDockItem(DockItem $item): self
    {
        return new self(
            $item->id,
            $item->inbox_id,
            $item->record,
            $item->is_pinned,
            $item->is_waiting,
            $item->version,
            $item->inbox->label,
        );
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function createdNotice(): string
    {
        return __('chat.dock_item.created_notice', ['chat' => $this->inboxLabel]);
    }
}
