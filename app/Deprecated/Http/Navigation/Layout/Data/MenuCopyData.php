<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Navigation\Layout\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\LiteralTypeScriptType;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * An item that copies the visible text of the record the menu was opened on.
 *
 * @deprecated
 */
#[TypeScript]
final class MenuCopyData extends Data
{
    public function __construct(
        #[LiteralTypeScriptType("'copy'")]
        public readonly string $type = 'copy',
    ) {}
}
