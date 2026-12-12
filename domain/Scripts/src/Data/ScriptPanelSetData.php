<?php

declare(strict_types=1);

namespace Domain\Scripts\Data;

use App\Engine\Data\JournalData;
use App\Http\Data\PageComponentData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The panels beside the script editor in their order, the key of the open one and the component that draws it.
 */
#[TypeScript]
final class ScriptPanelSetData extends JournalData
{
    /**
     * @param  list<ScriptPanelData>  $panels
     */
    public function __construct(
        public readonly string $openKey,
        public readonly PageComponentData $component,
        #[DataCollectionOf(ScriptPanelData::class)]
        public readonly array $panels,
    ) {}
}
