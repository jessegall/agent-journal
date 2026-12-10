<?php

declare(strict_types=1);

namespace App\Engine\Records\Resources;

use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;

/**
 * A link as it is sent out: its id and the two records it joins, each written type:id.
 */
final class LinkResource extends Resource
{
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly string $source,
        public readonly string $target,
    ) {}
}
