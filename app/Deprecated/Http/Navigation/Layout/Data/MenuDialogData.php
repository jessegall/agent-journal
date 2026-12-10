<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Navigation\Layout\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\LiteralTypeScriptType;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * An item that opens the dialog of the key the page that shows the menu provides, such as a reply.
 *
 * @deprecated
 */
#[TypeScript]
final class MenuDialogData extends Data
{
    public function __construct(
        public readonly string $key,
        #[LiteralTypeScriptType("'dialog'")]
        public readonly string $type = 'dialog',
    ) {}
}
