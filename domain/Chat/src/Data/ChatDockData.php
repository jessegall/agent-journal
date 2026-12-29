<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use App\Http\Data\PageActionData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The cards docked above a chat's message box, the newest last, with the dock's own texts.
 */
#[TypeScript]
final class ChatDockData extends JournalData
{
    /**
     * @param  string  $chatKey  the chat's own key, which this browser keeps the dock's folds under
     * @param  list<DockItemData>  $items
     * @param  string  $label
     * @param  int  $overflowCount
     * @param  string  $overflowLabel
     * @param  Option<PageActionData>  $closeFinished  closes the cards that are done; none while there are none
     */
    public function __construct(
        public readonly string $chatKey,
        #[DataCollectionOf(DockItemData::class)]
        public readonly array $items,
        public readonly string $label,
        public readonly int $overflowCount,
        public readonly string $overflowLabel,
        public readonly Option $closeFinished,
    ) {}
}
