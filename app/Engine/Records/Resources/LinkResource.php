<?php

declare(strict_types=1);

namespace App\Engine\Records\Resources;

use Spatie\LaravelData\Data;

/**
 * A link as it is sent out: its id and the two records it joins, each written type:id.
 */
final class LinkResource extends Data
{
    public function __construct(
        public readonly string $id,
        public readonly string $source,
        public readonly string $target,
    ) {}
}
