<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Engine\Data\JournalData;
use App\Http\Data\PageActionData;
use App\Http\Data\RecordCardData;
use Domain\Chat\Commands\UndockItem\UndockItemCommand;
use Domain\Chat\Commands\UpdateDockItem\UpdateDockItemCommand;
use Domain\Chat\Dto\DockItemActionPair;
use Domain\Chat\Enums\DockItemCloser;
use Domain\Chat\Models\DockItem;
use Domain\Core\Inboxes\Resources\InboxResource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A card docked above a chat's message box: its record's card, whether it is pinned, and its pin and close actions.
 */
#[TypeScript]
final class DockItemData extends JournalData
{
    public function __construct(
        public readonly string $key,
        public readonly RecordCardData $card,
        public readonly bool $isPinned,
        public readonly PageActionData $pin,
        public readonly PageActionData $close,
        public readonly string $fromLabel,
    ) {}

    /**
     * The docked item with its card, the chat it is docked in and its actions, each sending the version the page shows.
     */
    public static function ofItem(DockItem $item, InboxResource $chat, RecordCardData $card): self
    {
        $actions = self::ofActions($item);

        return new self(
            $item->id,
            $card,
            $item->is_pinned,
            $actions->pin,
            $actions->close,
            __('chat.dock.from_label', ['chat' => $chat->label]),
        );
    }

    /**
     * The pin and close actions of the docked item, each sending the version the page shows.
     */
    public static function ofActions(DockItem $item): DockItemActionPair
    {
        $values = [
            'inbox' => $item->inbox_id,
            'dockItem' => $item->id,
            'version' => $item->version,
        ];

        $pinLabel = $item->is_pinned ? __('chat.dock.unpin_label') : __('chat.dock.pin_label');

        $closeValues = [
            ...$values,
            'closer' => DockItemCloser::User,
        ];

        $pinValues = [
            ...$values,
            'state' => [
                'isPinned' => (int) ! $item->is_pinned,
            ],
        ];

        $pin = PageActionData::ofCommand($pinLabel, UpdateDockItemCommand::class, $item->inbox_id, $pinValues);

        $close = PageActionData::ofCommand(
            __('chat.dock.close_label'),
            UndockItemCommand::class,
            $item->inbox_id,
            $closeValues,
        );

        return DockItemActionPair::from(['pin' => $pin, 'close' => $close]);
    }
}
