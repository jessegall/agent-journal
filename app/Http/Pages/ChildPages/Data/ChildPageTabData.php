<?php

declare(strict_types=1);

namespace App\Http\Pages\ChildPages\Data;

use Spatie\LaravelData\Data;
use Spatie\LaravelData\Optional;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One tab of a page with tabs: its key, its name, how many records it holds and the address of its page.
 */
#[TypeScript]
final class ChildPageTabData extends Data
{
    public function __construct(
        public readonly string $key,
        public readonly string $label,
        public readonly int|Optional $count,
        public readonly string $href,
    ) {}
}
