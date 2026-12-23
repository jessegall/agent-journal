<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Some;
use App\Http\Data\PageActionData;
use App\Http\Enums\IconStatus;
use Domain\Chat\Commands\UndockItem\UndockItemCommand;
use Domain\Chat\Commands\UpdateDockItem\UpdateDockItemCommand;
use Domain\Chat\Dto\DockItemActionPair;
use Domain\Chat\Enums\DockItemCloser;
use Domain\Chat\Enums\RecordCardStatus;
use Domain\Chat\Models\DockItem;
use Domain\Core\Inboxes\Contracts\InboxContract;
use Spatie\LaravelData\Attributes\MapOutputName;
use Spatie\LaravelData\Optional;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A card docked above a chat's message box: its record's card, whether the user keeps it there, whether it is done, and
 * its pin and close actions, with its position in the chat where it has one. A failed card and a kept one are never done.
 */
#[TypeScript]
final class DockItemData extends JournalData
{
    public function __construct(
        public readonly string $key,
        public readonly RecordCardData $card,
        public readonly bool $isPinned,
        public readonly bool $isFinished,
        public readonly PageActionData $pin,
        public readonly PageActionData $close,
        public readonly string $fromLabel,
        #[MapOutputName('place')]
        public readonly DockItemPositionData|Optional $position = new Optional(),
    ) {}

    /**
     * The docked item with its card, the chat it is docked in and its actions, each sending the version the page shows.
     */
    public static function ofItem(DockItem $item, InboxContract $chat, RecordCardData $card): self
    {
        $actions = self::ofActions($item);

        return new self(
            $item->id,
            $card,
            $item->is_pinned,
            self::isFinished($item, $card),
            $actions->pin,
            $actions->close,
            __('chat.dock.from_label', ['chat' => $chat->label]),
        );
    }

    /**
     * The same item with its card's position in the chat.
     */
    public function withPosition(DockItemPositionData $position): self
    {
        return clone ($this, ['position' => $position]);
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

        $closeValues = [
            ...$values,
            'closer' => DockItemCloser::User,
        ];

        $pinValues = [
            ...$values,
            'state' => ['isPinned' => (int) ! $item->is_pinned],
        ];

        $pin = PageActionData::ofCommand(
            self::pinLabelOf($item),
            UpdateDockItemCommand::class,
            $item->inbox_id,
            $pinValues,
        );

        $close = PageActionData::ofCommand(
            __('chat.dock.close_label'),
            UndockItemCommand::class,
            $item->inbox_id,
            $closeValues,
        );

        return new DockItemActionPair($pin, $close);
    }

    /**
     * Whether the card may go: its record has ended without failing, and the user does not keep it.
     */
    private static function isFinished(DockItem $item, RecordCardData $card): bool
    {
        $hasFailed = $card->iconStatus->isSameAs(new Some(IconStatus::Failed));

        return $card->status->is(RecordCardStatus::Ended) && ! $hasFailed && ! $item->is_pinned;
    }

    /**
     * What the pin action of the item does: keep it in the dock, or stop doing so while it is kept.
     */
    private static function pinLabelOf(DockItem $item): string
    {
        if ($item->is_pinned) {
            return __('chat.dock.unpin_label');
        }

        return __('chat.dock.pin_label');
    }
}
