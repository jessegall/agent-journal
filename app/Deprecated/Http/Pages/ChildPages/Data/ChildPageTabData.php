<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Pages\ChildPages\Data;

use Spatie\LaravelData\Data;
use Spatie\LaravelData\Optional;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One tab of a page with tabs: its key, its name, how many records it holds, the address of its page and the props a
 * visit from another tab of the same record selects there.
 *
 * @deprecated
 */
#[TypeScript]
final class ChildPageTabData extends Data
{
    /**
     * @param  list<string>  $only
     */
    public function __construct(
        public readonly string $key,
        public readonly string $label,
        public readonly int|Optional $count,
        public readonly string $href,
        public readonly array $only,
    ) {}
}
