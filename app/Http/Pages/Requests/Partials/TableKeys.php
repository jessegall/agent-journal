<?php

declare(strict_types=1);

namespace App\Http\Pages\Requests\Partials;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
final class TableKeys extends Data
{
    public function __construct(
        public readonly string $search,
        public readonly string $status,
        public readonly string $sort,
    ) {}
}
