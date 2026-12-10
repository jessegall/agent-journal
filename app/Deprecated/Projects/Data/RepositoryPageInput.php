<?php

declare(strict_types=1);

namespace App\Deprecated\Projects\Data;

use Spatie\LaravelData\Attributes\Validation\Between;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Which repositories to read: the page, and the words their names are searched by.
 *
 * @deprecated
 */
#[TypeScript]
final class RepositoryPageInput extends Data
{
    public function __construct(
        #[Between(1, 100)]
        public readonly int $page = 1,
        #[Max(100)]
        public readonly string $words = '',
    ) {}
}
