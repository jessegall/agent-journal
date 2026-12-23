<?php

declare(strict_types=1);

namespace App\Engine\Shell\Segments;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Shell\Contracts;
use App\Engine\Shell\Segments\Dto\ShellCallProgress;
use App\Engine\Shell\Segments\Dto\ShellSegmentTime;
use App\Engine\Shell\Wrapping\Data\WrappedSegmentData;
use Carbon\CarbonInterface;
use Closure;
use Illuminate\Cache\CacheManager;
use Override;
use SensitiveParameter;

/**
 * Keeps the wrapped segments of each shell tool request and background process in the cache, by the id the journal
 * gave it, with when each started and stopped, and the line each requested command was rewritten to; no database.
 */
final readonly class ShellSegmentCache implements Contracts\ShellSegmentReader, Contracts\ShellSegmentWriter
{
    /**
     * How long a tool call's segments are kept, in seconds.
     */
    private const int KEPT_SECONDS_LIMIT = 86400;

    /**
     * The most segments kept per actor for telling whether one of them still runs.
     */
    private const int ACTOR_SEGMENTS_LIMIT = 50;

    /**
     * How long one change of a segment waits for another, in seconds.
     */
    private const int LOCK_SECONDS_LIMIT = 5;

    public function __construct(private CacheManager $cache) {}

    /**
     * Keeps the segments of an actor's shell tool request or background process, none of them started yet, each with
     * the id of the call it belongs to.
     *
     * @param  string  $actorId
     * @param  string  $toolCallId  the id the journal saved the request under, or the background process's id
     * @param  list<WrappedSegmentData>  $segments
     * @param  bool  $isOfSubagent  whether a native child of the actor runs them
     */
    public function register(string $actorId, string $toolCallId, array $segments, bool $isOfSubagent = false): void
    {
        $ids = array_map(self::idOf(...), $segments);

        foreach ($segments as $segment) {
            $record = [
                'actorId' => $actorId,
                'callId' => $toolCallId,
                'text' => $segment->text,
                'isOfSubagent' => $isOfSubagent,
            ];

            $this->cache->put($this->segmentKey($segment->id), $record, self::KEPT_SECONDS_LIMIT);
        }

        $actorKey = $this->actorKey($actorId);
        $recent = array_slice([...$this->cache->get($actorKey, []), ...$ids], -self::ACTOR_SEGMENTS_LIMIT);

        $this->cache->put($actorKey, $recent, self::KEPT_SECONDS_LIMIT);
        $this->cache->put($this->callKey($toolCallId), $ids, self::KEPT_SECONDS_LIMIT);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function segmentsOfCall(string $callId): ShellCallProgress
    {
        $ids = $this->cache->get($this->callKey($callId), []);

        return new ShellCallProgress($this->timesOf($ids));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function registerProcess(string $actorId, string $processId, string $command, string $token): void
    {
        $segment = WrappedSegmentData::from([
            'id' => $processId,
            'text' => $command,
        ]);

        $this->register($actorId, $processId, [$segment]);

        $this->change($processId, ['tokenHash' => self::hashOf($token)]);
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
     * Records when the segment started. One of a line that stopped before runs again, such as in a loop, so its earlier
     * end no longer counts; a background process runs only once.
     */
    public function start(string $segmentId, float $at): void
    {
        $this->changeRecord($segmentId, static function (array $record) use ($at): array {
            $isAgain = ! isset($record['tokenHash']) && isset($record['stoppedAt']) && $at >= $record['stoppedAt'];

            if ($isAgain) {
                unset($record['stoppedAt'], $record['exitCode']);
            }

            return [
                ...$record,
                'startedAt' => $at,
            ];
        });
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
     * @param  array<string, float|int|string|bool>  $values
     */
    private function change(string $segmentId, array $values): void
    {
        $this->changeRecord($segmentId, static fn (array $record): array => [...$record, ...$values]);
    }

    /**
     * Writes a kept segment's record as the change gives it back, one change at a time; a segment no longer kept stays
     * unknown.
     *
     * @param  string  $segmentId
     * @param  Closure(array<string, float|int|string|bool>): array<string, float|int|string|bool>  $change
     */
    private function changeRecord(string $segmentId, Closure $change): void
    {
        $key = $this->segmentKey($segmentId);

        if (! $this->cache->has($key)) {
            return;
        }

        $this->cache->lock("{$key}:lock", self::LOCK_SECONDS_LIMIT)->block(
            self::LOCK_SECONDS_LIMIT,
            fn () => $this->cache->put($key, $change($this->cache->get($key)), self::KEPT_SECONDS_LIMIT),
        );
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
            $record['isOfSubagent'] ?? false,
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
     * The cache key of the segment ids of one tool call.
     */
    private function callKey(string $callId): string
    {
        return "shell-call-segments:{$callId}";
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
