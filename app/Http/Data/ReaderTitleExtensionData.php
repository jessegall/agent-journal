<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Engine\Data\JournalData;
use App\Engine\Data\PageComponentData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What a domain adds to the line under the title of a record, drawn by a component of its own. A domain extends it with
 * the values that component draws.
 */
#[TypeScript]
class ReaderTitleExtensionData extends JournalData
{
    public function __construct(public readonly PageComponentData $component) {}
}
