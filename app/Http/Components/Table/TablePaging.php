<?php

declare(strict_types=1);

namespace App\Http\Components\Table;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
final class TablePaging extends Data
{
    public function __construct(
        public readonly string $parameter,
        public readonly int $size,
        public readonly int $page,
        public readonly int $lastPage,
        public readonly string|null $after = null,
        public readonly bool $isCursor = false,
        public readonly bool $isAppend = false,
    ) {}
}
