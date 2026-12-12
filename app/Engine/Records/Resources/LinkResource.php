<?php

declare(strict_types=1);

namespace App\Engine\Records\Resources;

use App\Engine\Data\JournalResource;
use Spatie\LaravelData\Attributes\Validation\Ulid;

/**
 * A link as it is sent out: its id and the two records it joins, each written type:id.
 */
final class LinkResource extends JournalResource
{
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly string $source,
        public readonly string $target,
    ) {}
}
