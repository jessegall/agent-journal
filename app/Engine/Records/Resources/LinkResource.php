<?php

declare(strict_types=1);

namespace App\Engine\Records\Resources;

use App\Engine\Attributes\Generated;
use App\Engine\Data\JournalResource;
use Illuminate\Support\Carbon;
use Spatie\LaravelData\Attributes\Validation\Ulid;

/**
 * A link as it is sent out: its id and the type and id of the two records it joins.
 */
#[Generated('resource-shapes')]
final class LinkResource extends JournalResource
{
    /**
     * @param  string  $id
     * @param  string  $actorId
     * @param  string  $sourceId
     * @param  string  $targetId
     * @param  string  $sourceType
     * @param  string  $targetType
     * @param  Carbon  $createdAt
     * @param  Carbon  $updatedAt
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly string $actorId,
        public readonly string $sourceId,
        public readonly string $targetId,
        public readonly string $sourceType,
        public readonly string $targetType,
        public readonly Carbon $createdAt,
        public readonly Carbon $updatedAt,
    ) {}
}
