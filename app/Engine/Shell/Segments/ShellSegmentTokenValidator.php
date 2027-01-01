<?php

declare(strict_types=1);

namespace App\Engine\Shell\Segments;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Sessions\Contracts\DriverRunContract;
use App\Engine\Sessions\Contracts\DriverRunStore;
use App\Engine\Sessions\DriverRunFilters;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Shell\Contracts\SegmentOwnerReader;
use App\Engine\Shell\Segments\Dto\ShellSegmentTime;
use Illuminate\Container\Attributes\Scoped;
use Override;
use SensitiveParameter;

/**
 * Checks whether a token may report about a shell segment.
 */
#[Scoped]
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
     * and those of its native agents.
     *
     * @param  list<string>  $segmentIds
     * @param  string  $token
     * @return bool
     */
    public function acceptsAll(array $segmentIds, #[SensitiveParameter] string $token): bool
    {
        return $this->runs->findFirst(DriverRunFilters::byToken($token))
            ->filter($this->acceptsRun($segmentIds, ?))
            ->isDefined();
    }

    /**
     * Whether the run brings the calls of the actors who run the segments: the agent's own, and those of its native agents.
     *
     * @param  list<string>  $segmentIds
     * @param  DriverRunContract  $run
     * @return bool
     */
    public function acceptsRun(array $segmentIds, DriverRunContract $run): bool
    {
        $actorIds = $this->segments->actorsOf($segmentIds);

        if ($actorIds === [] || array_diff($segmentIds, array_keys($actorIds)) !== []) {
            return false;
        }

        return self::bringsCallsOf($run, array_values(array_unique($actorIds)));
    }

    /**
     * Whether a segment is not known yet, while the token is of an open run: the report was quicker than the hook of the
     * tool that runs the line.
     *
     * @param  list<string>  $segmentIds
     * @param  string  $token
     * @return bool
     */
    public function isTooEarly(array $segmentIds, #[SensitiveParameter] string $token): bool
    {
        $hasUnknown = array_diff($segmentIds, array_keys($this->segments->actorsOf($segmentIds))) !== [];

        return $hasUnknown && $this->runs->exists(DriverRunFilters::byToken($token)->open());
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
            ->filterNot(static fn (ShellSegmentTime $segment): bool => $segment->isOfNative)
            ->flatMap(fn (): Option => $this->segments->actorOf($segmentId));
    }

    /**
     * Whether the calls of all the actors come in with the token of the run: its own agent, or a native agent.
     *
     * @param  DriverRunContract  $run
     * @param  list<string>  $actorIds
     * @return bool
     */
    private static function bringsCallsOf(DriverRunContract $run, array $actorIds): bool
    {
        $nativeIds = array_values(array_diff($actorIds, [$run->actorId]));

        if ($nativeIds === []) {
            return true;
        }

        $known = DriverRun::query()->inHostRun($run->id)->forActors($nativeIds);

        return $known->distinct()->count('actor_id') === count($nativeIds);
    }
}
