<?php

declare(strict_types=1);

namespace Domain\Scripts\Data;

use App\Engine\Data\JournalData;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A Store panel, beside a script or an agent: the values kept, and Clear store, which asks first.
 */
#[TypeScript]
final class ScriptStorePanelData extends JournalData
{
    /**
     * What the button that clears the script's values says.
     */
    #[Computed]
    public string $clearLabel {
        get => __('scripts.store_panel.clear_label');
    }

    /**
     * What the button that keeps the values says.
     */
    #[Computed]
    public string $cancelLabel {
        get => __('scripts.store_panel.cancel_label');
    }

    /**
     * What the button that clears one shared value says.
     */
    #[Computed]
    public string $clearSharedLabel {
        get => __('scripts.store_panel.clear_shared_label');
    }

    /**
     * @param  string  $title
     * @param  string  $emptyLine  what the panel says while nothing is kept
     * @param  string  $clearQuestion  the question Clear store asks first
     * @param  list<ScriptStoreItemData>  $items
     * @param  string  $clearHref  the address that clears what the panel shows
     */
    public function __construct(
        public readonly string $title,
        public readonly string $emptyLine,
        public readonly string $clearQuestion,
        #[DataCollectionOf(ScriptStoreItemData::class)]
        public readonly array $items,
        public readonly string $clearHref,
    ) {}
}
