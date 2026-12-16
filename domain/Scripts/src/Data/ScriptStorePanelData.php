<?php

declare(strict_types=1);

namespace Domain\Scripts\Data;

use App\Engine\Data\JournalData;
use App\Http\Data\PageActionData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A Store panel, beside a script or an agent: the values kept, and Clear store, which confirms first.
 */
#[TypeScript]
final class ScriptStorePanelData extends JournalData
{
    /**
     * @param  string  $title
     * @param  string  $emptyLine  what the panel says while nothing is kept
     * @param  PageActionData  $clear  Clear store, which asks first
     * @param  list<ScriptStoreItemData>  $items
     */
    public function __construct(
        public readonly string $title,
        public readonly string $emptyLine,
        public readonly PageActionData $clear,
        #[DataCollectionOf(ScriptStoreItemData::class)]
        public readonly array $items,
    ) {}
}
