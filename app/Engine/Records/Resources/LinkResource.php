<?php

declare(strict_types=1);

namespace App\Engine\Records\Resources;

use App\Engine\Data\JournalResource;
use Illuminate\Support\Carbon;
use Spatie\LaravelData\Attributes\Validation\Ulid;

/**
 * A link as it is sent out: its id and the type and id of the two records it joins.
 */
final class LinkResource extends JournalResource
{
    /**
     * @param  string  $id
     * @param  string  $actorId
     * @param  string  $sourceType
     * @param  string  $sourceId
     * @param  string  $targetType
     * @param  string  $targetId
     * @param  Carbon  $createdAt
     * @param  Carbon  $updatedAt
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly string $actorId,
        public readonly string $sourceType,
        public readonly string $sourceId,
        public readonly string $targetType,
        public readonly string $targetId,
        public readonly Carbon $createdAt,
        public readonly Carbon $updatedAt,
    ) {}
}
