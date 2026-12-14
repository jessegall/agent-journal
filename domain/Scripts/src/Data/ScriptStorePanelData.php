<?php

declare(strict_types=1);

namespace Domain\Scripts\Data;

use App\Engine\Data\JournalData;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The Store panel beside a script: the values the script keeps, and Clear store, which asks first.
 */
#[TypeScript]
final class ScriptStorePanelData extends JournalData
{
    /**
     * The panel's title.
     */
    #[Computed]
    public string $title {
        get => __('scripts.store_panel.title');
    }

    /**
     * What the panel says while the script keeps no value.
     */
    #[Computed]
    public string $emptyLine {
        get => __('scripts.store_panel.empty_line');
    }

    /**
     * What the button that clears the script's values says.
     */
    #[Computed]
    public string $clearLabel {
        get => __('scripts.store_panel.clear_label');
    }

    /**
     * The question Clear store asks first.
     */
    #[Computed]
    public string $clearQuestion {
        get => __('scripts.store_panel.clear_question');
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
     * @param  list<ScriptStoreItemData>  $items  the values of this script first, then the shared ones it names
     * @param  string  $clearHref  the address that clears the values of this script for every actor
     */
    public function __construct(
        #[DataCollectionOf(ScriptStoreItemData::class)]
        public readonly array $items,
        public readonly string $clearHref,
    ) {}
}
