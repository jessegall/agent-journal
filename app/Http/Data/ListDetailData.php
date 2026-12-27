<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Engine\Data\JournalData;
use App\Engine\Data\PageComponentData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What a list page shows beside its list, such as the reader of the record that is open.
 */
#[TypeScript]
final class ListDetailData extends JournalData
{
    /**
     * @param  PageComponentData  $component
     * @param  bool  $isListHidden  whether it takes the whole page, with a way back to the list in its place
     */
    public function __construct(public readonly PageComponentData $component, public readonly bool $isListHidden) {}
}
