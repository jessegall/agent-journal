<?php

declare(strict_types=1);

namespace App\Http\Pages\ListPage\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Where a paged list stands, and the address parameter that names its page.
 */
#[TypeScript]
final class ListPagePagerData extends Data
{
    public function __construct(
        public readonly int $page,
        public readonly int $lastPage,
        public readonly string $parameter = 'page',
    ) {}
}
