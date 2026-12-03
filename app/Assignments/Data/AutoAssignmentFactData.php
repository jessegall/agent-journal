<?php

declare(strict_types=1);

namespace App\Assignments\Data;

use App\Support\AutoAssignmentFact;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Data;

/**
 * One stored auto-assignment in a list: whose, for which type, on or off, its candidates key, size and revision, and when
 * it last gave an item, if ever.
 */
final class AutoAssignmentFactData extends Data
{
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly string $actorType,
        #[Ulid]
        public readonly string $actorId,
        public readonly string $assignableType,
        public readonly bool $isEnabled,
        public readonly string $candidates,
        public readonly int $size,
        public readonly int $revision,
        public readonly CarbonImmutable|null $lastServedAt = null,
    ) {}

    public static function fromFact(AutoAssignmentFact $fact): self
    {
        $actor = $fact->key->actor;

        return self::from([
            'id' => $fact->id,
            'actorType' => $actor->type,
            'actorId' => $actor->id,
            'assignableType' => $fact->key->assignableType,
            'isEnabled' => $fact->isEnabled,
            'candidates' => $fact->candidates->type,
            'size' => $fact->size,
            'revision' => $fact->revision,
            'lastServedAt' => $fact->lastServedAt,
        ]);
    }
}
