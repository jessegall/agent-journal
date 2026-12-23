<?php

declare(strict_types=1);

namespace App\Engine\Shell\Segments;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Sessions\Contracts\DriverRunStore;
use App\Engine\Sessions\Models\DriverRun;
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
     * Whether the token was made for the segment itself, or for the run that brings the calls of the actor who runs it.
     */
    public function accepts(string $segmentId, #[SensitiveParameter] string $token): bool
    {
        return $this->segments->acceptsToken($segmentId, $token) || $this->acceptsAll([$segmentId], $token);
    }

    /**
     * Whether the token was made for the run that brings the calls of the actors who run the segments: the agent's own,
     * and those of the subagents its driver started itself.
     *
     * @param  list<string>  $segmentIds
     * @param  string  $token
     * @return bool
     */
    public function acceptsAll(array $segmentIds, #[SensitiveParameter] string $token): bool
    {
        $actorIds = [];

        foreach ($segmentIds as $segmentId) {
            foreach ($this->segments->actorOf($segmentId) as $actorId) {
                $actorIds[$segmentId] = $actorId;
            }
        }

        if ($actorIds === [] || array_diff($segmentIds, array_keys($actorIds)) !== []) {
            return false;
        }

        return $this->runs->runWithToken($token)
            ->filter(static fn (DriverRun $run): bool => self::bringsCallsOfAll($run, $actorIds))
            ->isDefined();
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
     * Whether the calls of every actor come in with the token of the run: its own agent, or a subagent the run's driver
     * started itself.
     *
     * @param  DriverRun  $run
     * @param  array<string, string>  $actorIds
     * @return bool
     */
    private static function bringsCallsOfAll(DriverRun $run, array $actorIds): bool
    {
        $childIds = array_diff(array_unique($actorIds), [$run->actor_id]);

        return $childIds === []
            || $run->observedRuns()->whereIn('actor_id', $childIds)->distinct()->count('actor_id') === count($childIds);
    }
}
