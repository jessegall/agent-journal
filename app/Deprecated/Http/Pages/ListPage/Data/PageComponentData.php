<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Pages\ListPage\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A component a page names for a part of its layout, such as its own list row: its owner (a domain's key, or null for
 * core) and its path from the owner's resources/js folder, without .vue.
 *
 * @deprecated
 */
#[TypeScript]
final class PageComponentData extends Data
{
    public function __construct(
        public readonly string|null $owner,
        public readonly string $path,
    ) {}
}
