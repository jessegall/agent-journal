<?php

declare(strict_types=1);

namespace App\Skills\Values;

use Spatie\LaravelData\Data;

/**
 * One request to read a skill still waiting for its read: the request's key, the skill and when it was made.
 */
final class PendingSkillRead extends Data
{
    public function __construct(
        public readonly string $ask,
        public readonly string $skill,
        public readonly int $askedAt,
    ) {}

    /**
     * Whether a read of the skill at that moment answers this request: the same skill, read after it was made.
     */
    public function isAnsweredBy(string $skillKey, int $atMicroseconds): bool
    {
        return $this->skill === $skillKey && $this->askedAt <= $atMicroseconds;
    }
}
