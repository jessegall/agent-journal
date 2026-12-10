<?php

declare(strict_types=1);

namespace App\Deprecated\Skills\Data;

use App\Deprecated\Data\Attributes\Rules\ExternalId;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Data;

/**
 * What a stored skill write saved: the skill's id and number and the revision it appended. Publication is still
 * pending; nothing says an agent has read it.
 *
 * @deprecated
 */
final class SkillRevisionResult extends Data
{
    public function __construct(
        #[Ulid]
        public readonly string $skillId,
        public readonly int $number,
        public readonly int $revision,
        public readonly bool $isPublicationPending,
        #[ExternalId('the caller')]
        public readonly string $requestId,
    ) {}
}
