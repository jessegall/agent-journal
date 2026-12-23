<?php

declare(strict_types=1);

namespace App\Engine\Shell\Segments;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Sessions\Contracts\DriverRunStore;
use App\Engine\Shell\Contracts\SegmentOwnerReader;
use App\Engine\Shell\Segments\Dto\ShellSegmentTime;
use Override;
use SensitiveParameter;

/**
 * Checks whether a token may report about a shell segment.
 */
final readonly class ShellSegmentTokenValidator implements SegmentOwnerReader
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
     * {@inheritDoc}
     */
    #[Override]
    public function ownerOf(string $segmentId, #[SensitiveParameter] string $token): Option
    {
        if (! $this->accepts($segmentId, $token)) {
            return new None();
        }

        return $this->segments->segment($segmentId)
            ->filterNot(static fn (ShellSegmentTime $segment): bool => $segment->isOfSubagent)
            ->flatMap(fn (): Option => $this->segments->actorOf($segmentId));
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
