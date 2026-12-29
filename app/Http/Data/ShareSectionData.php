<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Engine\Data\JournalData;
use App\Engine\Data\PageComponentData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A part of the share dialog: the component that draws it and what it is given as its content.
 */
#[TypeScript]
final class ShareSectionData extends JournalData
{
    public function __construct(
        public readonly PageComponentData $component,
        public readonly JournalData $content,
    ) {}
}
