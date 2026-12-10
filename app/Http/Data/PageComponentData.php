<?php

declare(strict_types=1);

namespace App\Http\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A Vue component a page names for a layout to draw, such as the reader beside a list: the domain that owns it, or none
 * for the app's own, and its path under that owner's resources/js.
 */
#[TypeScript]
final class PageComponentData extends Data
{
    public function __construct(
        public readonly string|null $owner,
        public readonly string $path,
    ) {}
}
