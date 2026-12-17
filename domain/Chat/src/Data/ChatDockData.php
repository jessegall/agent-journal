<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Engine\Data\JournalData;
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
     * @param  string  $foldLabel
     * @param  string  $unfoldLabel
     * @param  string  $openLabel
     */
    public function __construct(
        public readonly string $chatKey,
        #[DataCollectionOf(DockItemData::class)]
        public readonly array $items,
        public readonly string $label,
        public readonly string $foldLabel,
        public readonly string $unfoldLabel,
        public readonly string $openLabel,
    ) {}
}
