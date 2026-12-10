<?php

declare(strict_types=1);

namespace App\Deprecated\States\Data;

use Spatie\LaravelData\Data;

/**
 * One request to read a skill still waiting for its read: the request's key, the skill and when it was made.
 *
 * @deprecated
 */
final class PendingSkillRead extends Data
{
    public function __construct(
        public readonly string $request,
        public readonly string $skill,
        public readonly int $requestedAt,
    ) {}

    /**
     * Whether a read of the skill at that moment answers this request: the same skill, read after it was made.
     */
    public function isRepliedBy(string $skillKey, int $atMicroseconds): bool
    {
        return $this->skill === $skillKey && $this->requestedAt <= $atMicroseconds;
    }
}
