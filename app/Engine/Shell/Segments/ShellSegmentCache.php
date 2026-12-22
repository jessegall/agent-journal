<?php

declare(strict_types=1);

namespace App\Engine\Shell\Segments;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Shell\Contracts;
use App\Engine\Shell\Segments\Dto\ShellSegmentTime;
use App\Engine\Shell\Wrapping\Data\WrappedSegmentData;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Contracts\Cache\Repository;
use Override;
use SensitiveParameter;

/**
 * Keeps the wrapped segments of each shell tool request and background process in the cache, by the id the journal
 * gave it, with when each started and stopped, and the line each requested command was rewritten to; no database.
 */
final readonly class ShellSegmentCache implements Contracts\ShellSegmentReader
{
    /**
     * How long a tool call's segments are kept, in seconds.
     */
    private const int KEPT_SECONDS_LIMIT = 86400;

    /**
     * The most segments kept per actor for telling whether one of them still runs.
     */
    private const int ACTOR_SEGMENTS_LIMIT = 50;

    public function __construct(private Repository $cache) {}

    /**
     * Keeps the segments of an actor's shell tool request or background process, none of them started yet, each with
     * the id of the call it belongs to.
     *
     * @param  string  $actorId
     * @param  string  $toolCallId  the id the journal saved the request under, or the background process's id
     * @param  list<WrappedSegmentData>  $segments
     */
    public function register(string $actorId, string $toolCallId, array $segments): void
    {
        $ids = array_map(self::idOf(...), $segments);

        foreach ($segments as $segment) {
            $record = [
                'actorId' => $actorId,
                'callId' => $toolCallId,
                'text' => $segment->text,
            ];

            $this->cache->put($this->segmentKey($segment->id), $record, self::KEPT_SECONDS_LIMIT);
        }

        $actorKey = $this->actorKey($actorId);
        $recent = array_slice([...$this->cache->get($actorKey, []), ...$ids], -self::ACTOR_SEGMENTS_LIMIT);

        $this->cache->put($actorKey, $recent, self::KEPT_SECONDS_LIMIT);
    }

    /**
     * Keeps a background process the journal starts as the one segment of a call of its own, started now, with the hash
     * of the token it reports with.
     */
    public function registerProcess(string $actorId, string $processId, string $command, string $token): void
    {
        $segment = WrappedSegmentData::from([
            'id' => $processId,
            'text' => $command,
        ]);

        $startedAt = CarbonImmutable::now()->getTimestampMs() / 1000;

        $this->register($actorId, $processId, [$segment]);

        $this->change($processId, ['tokenHash' => self::hashOf($token)]);
        $this->start($processId, $startedAt);
    }

    /**
     * Whether the token is the one the segment was started with to report its start and end.
     */
    public function acceptsToken(string $segmentId, string $token): bool
    {
        $record = $this->cache->get($this->segmentKey($segmentId));

        $kept = Option::fromValue($record['tokenHash'] ?? null);

        return $kept->filter(static fn (string $hash): bool => hash_equals($hash, self::hashOf($token)))->isDefined();
    }

    /**
     * Whether a command the actor started since the time still runs; one whose container is gone never reports its end.
     */
    public function hasRunningSegmentSince(string $actorId, CarbonInterface $since): bool
    {
        $recentIds = $this->cache->get($this->actorKey($actorId), []);
        $times = $this->timesOf($recentIds);

        return array_any($times, static fn (ShellSegmentTime $time): bool => $time->isRunningSince($since));
    }

    /**
     * Keeps the line an actor's requested command was rewritten to, for a program that runs its commands through the
     * journal's shell.
     */
    public function rememberLine(string $actorId, string $command, string $line): void
    {
        $this->cache->put($this->lineKey($actorId, $command), $line, self::KEPT_SECONDS_LIMIT);
    }

    /**
     * The line an actor's requested command was rewritten to, or none when it was not rewritten.
     *
     * @param  string  $actorId
     * @param  string  $command
     * @return Option<string>
     */
    public function lineOf(string $actorId, string $command): Option
    {
        $line = $this->cache->get($this->lineKey($actorId, $command));

        return Option::fromValue($line);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function actorOf(string $segmentId): Option
    {
        $record = $this->cache->get($this->segmentKey($segmentId));

        return Option::fromValue($record['actorId'] ?? null);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function actorWithProcessToken(string $processId, #[SensitiveParameter] string $token): Option
    {
        $isRunning = $this->segment($processId)
            ->filter(static fn (ShellSegmentTime $time): bool => $time->stoppedAt->isEmpty())
            ->isDefined();

        return $this->actorOf($processId)->filter(fn (): bool => $isRunning && $this->acceptsToken($processId, $token));
    }

    /**
     * Records when the segment started.
     */
    public function start(string $segmentId, float $at): void
    {
        $this->change($segmentId, ['startedAt' => $at]);
    }

    /**
     * Records when the segment stopped and the code it ended with.
     */
    public function stop(string $segmentId, float $at, int $exitCode): void
    {
        $this->change($segmentId, [
            'stoppedAt' => $at,
            'exitCode' => $exitCode,
        ]);
    }

    /**
     * Writes values into a kept segment's record; a segment no longer kept stays unknown.
     *
     * @param  string  $segmentId
     * @param  array<string, float|int|string>  $values
     */
    private function change(string $segmentId, array $values): void
    {
        $key = $this->segmentKey($segmentId);
        $record = $this->cache->get($key);

        if ($record === null) {
            return;
        }

        $this->cache->put($key, [...$record, ...$values], self::KEPT_SECONDS_LIMIT);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function segment(string $segmentId): Option
    {
        $record = $this->cache->get($this->segmentKey($segmentId));

        if ($record === null) {
            return new None();
        }

        $startedAt = Option::fromValue($record['startedAt'] ?? null);
        $stoppedAt = Option::fromValue($record['stoppedAt'] ?? null);
        $exitCode = Option::fromValue($record['exitCode'] ?? null);

        return new Some(new ShellSegmentTime(
            $segmentId,
            $record['callId'],
            $record['text'],
            $startedAt,
            $stoppedAt,
            $exitCode,
        ));
    }

    /**
     * The times of the segments that are still kept.
     *
     * @param  array<string>  $segmentIds
     * @return list<ShellSegmentTime>
     */
    private function timesOf(array $segmentIds): array
    {
        $times = [];

        foreach ($segmentIds as $segmentId) {
            array_push($times, ...$this->segment($segmentId));
        }

        return $times;
    }

    /**
     * The cache key of an actor's recent segment ids, the newest last.
     */
    private function actorKey(string $actorId): string
    {
        return "shell-actor-segments:{$actorId}";
    }

    /**
     * The cache key of the line an actor's command was rewritten to.
     */
    private function lineKey(string $actorId, string $command): string
    {
        $digest = hash('sha256', $command);

        return "shell-line:{$actorId}:{$digest}";
    }

    /**
     * The cache key of one segment's record.
     */
    private function segmentKey(string $segmentId): string
    {
        return "shell-call-segment:{$segmentId}";
    }

    /**
     * The hash a token is kept as.
     */
    private static function hashOf(string $token): string
    {
        return hash('sha256', $token);
    }

    /**
     * The id of a wrapped segment.
     */
    private static function idOf(WrappedSegmentData $segment): string
    {
        return $segment->id;
    }
}
