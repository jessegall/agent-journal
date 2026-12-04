<?php

declare(strict_types=1);

namespace App\Projects\Dtos;

use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Dto;

final class FolderSearchResult extends Dto
{
    /**
     * @param  list<string>  $paths
     * @param  list<string>  $failedRoots
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly array $paths,
        public readonly array $failedRoots,
        public readonly bool $shouldNarrow,
    ) {}
}
