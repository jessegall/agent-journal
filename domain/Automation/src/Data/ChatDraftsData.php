<?php

declare(strict_types=1);

namespace Domain\Automation\Data;

use App\Engine\Data\JournalData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The drafts of a chat, each as an item of its list and as its fields, and what a new one starts from.
 */
#[TypeScript]
final class ChatDraftsData extends JournalData
{
    /**
     * @param  list<AutomationListItemData>  $items
     * @param  list<AutomationDraftData>  $drafts
     * @param  string  $place
     * @param  string  $createHref  starts a draft without leaving the chat
     * @param  list<AutomationExampleData>  $examples  the first few
     * @param  string  $examplesHref  the page with all of them
     */
    public function __construct(
        #[DataCollectionOf(AutomationListItemData::class)]
        public readonly array $items,
        #[DataCollectionOf(AutomationDraftData::class)]
        public readonly array $drafts,
        public readonly string $place,
        public readonly string $createHref,
        #[DataCollectionOf(AutomationExampleData::class)]
        public readonly array $examples,
        public readonly string $examplesHref,
    ) {}
}
