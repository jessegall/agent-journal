<?php

declare(strict_types=1);

namespace App\Engine\Shell\Segments;

use App\Engine\Sessions\Contracts\DriverRunStore;

/**
 * Checks whether a token may report about a shell segment.
 */
final readonly class ShellSegmentTokenValidator
{
    public function __construct(private ShellSegmentCache $segments, private DriverRunStore $runs) {}

    /**
     * Whether the token was made for the segment itself, or for a run of the actor whose tool call holds it.
     */
    public function accepts(string $segmentId, string $token): bool
    {
        return $this->segments->acceptsToken($segmentId, $token) || $this->isFromRunOfOwner($segmentId, $token);
    }

    /**
     * Whether the token names a run of the actor whose tool call holds the segment.
     */
    private function isFromRunOfOwner(string $segmentId, string $token): bool
    {
        $run = $this->runs->runWithToken($token);
        $owner = $this->segments->actorOf($segmentId);

        return $run->isDefined() && $owner->isDefined() && $owner->get() === $run->get()->actor_id;
    }
}
