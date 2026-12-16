<?php

declare(strict_types=1);

namespace App\Engine\Shell\Segments;

use App\Engine\Shell\Segments\Dto\ShellSegmentTime;
use App\Engine\Shell\Wrapping\Data\WrappedSegmentData;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Contracts\Cache\Repository;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;

/**
 * Keeps the wrapped segments of each shell tool request and background process in the cache, by the id the journal
 * gave it, with when each started and stopped, and the line each requested command was rewritten to; no database.
 */
final readonly class ShellSegmentCache
{
    /**
     * How long a tool call's segments are kept, in seconds.
     */
    private const int KEPT_SECONDS_LIMIT = 86400;

    /**
     * The most segments kept per actor for finding the one it waits for.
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

        $this->cache->put($this->toolCallKey($toolCallId), $ids, self::KEPT_SECONDS_LIMIT);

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
        $segment = WrappedSegmentData::from(['id' => $processId, 'text' => $command]);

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
     * The newest of an actor's recent segments that reads as the command, or starts with it, such as the command with
     * its redirections, and may still be waited for; none when no such segment runs.
     *
     * @param  string  $actorId
     * @param  string  $command
     * @return Option<ShellSegmentTime>
     */
    public function awaitableSegmentOf(string $actorId, string $command): Option
    {
        $ids = $this->searchedIdsOf($actorId);
        $times = array_map($this->timeOf(...), $ids);
        $kept = array_filter($times);

        return self::newestAwaitable($kept, trim($command));
    }

    /**
     * Whether a command the actor started since the time still runs; one whose container is gone never reports its end.
     */
    public function hasRunningSegmentSince(string $actorId, CarbonInterface $since): bool
    {
        $recentIds = $this->cache->get($this->actorKey($actorId), []);
        $times = array_map($this->timeOf(...), $recentIds);
        $kept = array_filter($times);

        return array_any($kept, static fn (ShellSegmentTime $time): bool => $time->isRunningSince($since));
    }

    /**
     * The first of the segments, newest first, that reads as the text or starts with it as a whole word and may still be
     * waited for; none when none does.
     *
     * @param  array<ShellSegmentTime>  $times
     * @param  string  $text
     * @return Option<ShellSegmentTime>
     */
    private static function newestAwaitable(array $times, string $text): Option
    {
        foreach ($times as $time) {
            $isNamed = $time->text === $text || str_starts_with($time->text, "{$text} ");
            $isAwaited = $isNamed && $time->allowsAwait();

            if ($isAwaited) {
                return new Some($time);
            }
        }

        return None::create();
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
     * The actor whose tool call holds the segment, or none when the segment is not kept.
     *
     * @param  string  $segmentId
     * @return Option<string>
     */
    public function actorOf(string $segmentId): Option
    {
        $record = $this->cache->get($this->segmentKey($segmentId));

        return Option::fromValue($record['actorId'] ?? null);
    }

    /**
     * Records when the segment started.
     */
    public function start(string $segmentId, float $at): void
    {
        $this->change($segmentId, ['startedAt' => $at]);

        foreach ($this->actorOf($segmentId) as $actorId) {
            $running = $this->cache->get($this->runningKey($actorId), []);

            $this->cache->put($this->runningKey($actorId), [...$running, $segmentId], self::KEPT_SECONDS_LIMIT);
        }
    }

    /**
     * Records when the segment stopped and the code it ended with.
     */
    public function stop(string $segmentId, float $at, int $exitCode): void
    {
        $this->change($segmentId, ['stoppedAt' => $at, 'exitCode' => $exitCode]);

        foreach ($this->actorOf($segmentId) as $actorId) {
            $left = $this->runningIdsWithout($actorId, $segmentId);

            $this->cache->put($this->runningKey($actorId), $left, self::KEPT_SECONDS_LIMIT);
        }
    }

    /**
     * The segments of a tool request or background process in the order of its line, with their times; none when it has
     * none.
     *
     * @param  string  $toolCallId  the id the journal saved the request under, or the background process's id
     * @return list<ShellSegmentTime>
     */
    public function segmentsOf(string $toolCallId): array
    {
        $ids = $this->cache->get($this->toolCallKey($toolCallId), []);

        $times = array_map($this->timeOf(...), $ids);
        $kept = array_filter($times);

        return array_values($kept);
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
     * One kept segment with its times, or none when it is no longer kept.
     *
     * @param  string  $segmentId
     * @return Option<ShellSegmentTime>
     */
    public function segment(string $segmentId): Option
    {
        return Option::fromValue($this->timeOf($segmentId));
    }

    /**
     * The time of one kept segment, or null when it is no longer kept.
     */
    private function timeOf(string $segmentId): ShellSegmentTime|null
    {
        $record = $this->cache->get($this->segmentKey($segmentId));

        if ($record === null) {
            return null;
        }

        $startedAt = Option::fromValue($record['startedAt'] ?? null);
        $stoppedAt = Option::fromValue($record['stoppedAt'] ?? null);
        $exitCode = Option::fromValue($record['exitCode'] ?? null);

        return ShellSegmentTime::from([
            'id' => $segmentId,
            'callId' => $record['callId'],
            'text' => $record['text'],
            'startedAt' => $startedAt,
            'stoppedAt' => $stoppedAt,
            'exitCode' => $exitCode,
        ]);
    }

    /**
     * The cache key of an actor's recent segment ids, the newest last.
     */
    private function actorKey(string $actorId): string
    {
        return "shell-actor-segments:{$actorId}";
    }

    /**
     * The ids of the actor's segments a wait may name, newest first: those still running, then the last fifty shown.
     *
     * @param  string  $actorId
     * @return list<string>
     */
    private function searchedIdsOf(string $actorId): array
    {
        $runningIds = array_reverse($this->cache->get($this->runningKey($actorId), []));
        $recentIds = array_reverse($this->cache->get($this->actorKey($actorId), []));

        $ids = [
            ...$runningIds,
            ...$recentIds, ];

        return array_values(array_unique($ids));
    }

    /**
     * The ids of the actor's running segments without the one that stopped.
     *
     * @param  string  $actorId
     * @param  string  $segmentId
     * @return list<string>
     */
    private function runningIdsWithout(string $actorId, string $segmentId): array
    {
        $running = $this->cache->get($this->runningKey($actorId), []);
        $left = array_diff($running, [$segmentId]);

        return array_values($left);
    }

    /**
     * The cache key of the ids of an actor's segments that started and did not stop, however many came after them.
     */
    private function runningKey(string $actorId): string
    {
        return "shell-actor-running:{$actorId}";
    }

    /**
     * The cache key of the segment ids of a tool request or background process.
     */
    private function toolCallKey(string $toolCallId): string
    {
        return "shell-call-segments:{$toolCallId}";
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
