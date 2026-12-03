<?php

declare(strict_types=1);

namespace App\Skills\Data;

use Spatie\LaravelData\Dto;

/**
 * What a stored skill write saved: the skill's id and number and the revision it appended. Publication is still
 * pending; nothing says an agent has read it.
 */
final class SkillRevisionResult extends Dto
{
    public function __construct(
        public readonly string $skillId,
        public readonly int $number,
        public readonly int $revision,
        public readonly bool $isPublicationPending,
        public readonly string $requestId,
    ) {}
}
