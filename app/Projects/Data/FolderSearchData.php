<?php

declare(strict_types=1);

namespace App\Projects\Data;

use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
final class FolderSearchData extends Data
{
    /**
     * @param  list<string>  $paths
     * @param  list<string>  $failedRoots
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly string $name,
        public readonly string $status,
        public readonly array $paths,
        public readonly array $failedRoots,
        public readonly bool $shouldNarrow,
    ) {}
}
