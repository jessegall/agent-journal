<?php

declare(strict_types=1);

namespace App\Engine\Shell\Segments;

use App\Engine\Options\Option;
use App\Engine\Shell\Contracts;
use App\Engine\Shell\Lines\Data\WrappedSegmentData;
use App\Engine\Shell\Segments\Dto\ShellCallProgress;
use App\Engine\Shell\Segments\Dto\ShellSegmentTime;
use Illuminate\Cache\CacheManager;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Support\Arr;
use Override;
use SensitiveParameter;

/**
 * Keeps the wrapped segments of each shell tool request and background process in the cache, by the id the journal
 * gave it, with when each started and stopped, and the line each requested command was rewritten to; no database.
 */
#[Scoped]
final readonly class ShellSegmentCache implements Contracts\ShellSegmentReader, Contracts\ShellSegmentWriter
{
    /**
     * How long a tool call's segments are kept, in seconds.
     */
    private const int KEPT_SECONDS_LIMIT = 86400;

    /**
     * What stands in the record of every segment. One that an earlier version of the journal kept without one of these
     * counts as no longer kept.
     */
    private const array RECORD_KEYS = ['actorId', 'callId', 'text', 'isOfNative'];

    /**
     * The most segments kept per actor for telling whether one of them still runs.
     */
    private const int ACTOR_SEGMENTS_LIMIT = 50;

    public function __construct(private CacheManager $cache) {}

    /**
     * Keeps the segments of an actor's shell tool request or background process, none of them started yet, each with
     * the id of the call it belongs to.
     *
     * @param  string  $actorId
     * @param  string  $toolCallId  the id the journal saved the request under, or the background process's id
     * @param  list<WrappedSegmentData>  $segments
     * @param  bool  $isOfNative  whether a native child of the actor runs them
     */
    public function register(string $actorId, string $toolCallId, array $segments, bool $isOfNative = false): void
    {
        $ids = array_map(self::idOf(...), $segments);
        $actorKey = $this->actorKey($actorId);
        $recent = array_slice([...$this->cache->get($actorKey, []), ...$ids], -self::ACTOR_SEGMENTS_LIMIT);

        $values = [
            $actorKey => $recent,
            $this->callKey($toolCallId) => $ids,
        ];

        foreach ($segments as $segment) {
            $values[$this->segmentKey($segment->id)] = [
                'actorId' => $actorId,
                'callId' => $toolCallId,
                'text' => $segment->text,
                'isOfNative' => $isOfNative,
            ];
        }

        $this->cache->putMany($values, self::KEPT_SECONDS_LIMIT);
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
        $this->registerAgentProcess($actorId, $processId, $command, $token);

        $this->cache->put(self::journalKey($processId), true, self::KEPT_SECONDS_LIMIT);
    }

    /**
     * Keeps the segment of a background process an agent started, with the token it reports with.
     */
    public function registerAgentProcess(string $actorId, string $processId, string $command, string $token): void
    {
        $segment = WrappedSegmentData::from([
            'id' => $processId,
            'text' => $command,
        ]);

        $this->register($actorId, $processId, [$segment]);

        $this->cache->put(self::tokenKey($processId), self::hashOf($token), self::KEPT_SECONDS_LIMIT);
    }

    /**
     * Whether the token is the one the segment was started with to report its start and end.
     */
    public function acceptsToken(string $segmentId, string $token): bool
    {
        $kept = Option::fromValue($this->cache->get(self::tokenKey($segmentId)));

        return $kept->filter(static fn (string $hash): bool => hash_equals($hash, self::hashOf($token)))->isDefined();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function actorOf(string $segmentId): Option
    {
        return Option::fromArraysValue($this->actorsOf([$segmentId]), $segmentId);
    }

    /**
     * Who runs each of the segments, by its id, read from the cache at once; one that is not known is left out.
     *
     * @param  list<string>  $segmentIds
     * @return array<string, string>
     */
    public function actorsOf(array $segmentIds): array
    {
        $kept = $this->cache->many(array_map($this->segmentKey(...), $segmentIds));
        $actorIds = [];

        foreach ($segmentIds as $segmentId) {
            foreach (Option::fromValue($kept[$this->segmentKey($segmentId)]) as $record) {
                $actorIds[$segmentId] = $record['actorId'];
            }
        }

        return $actorIds;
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
        if (! $this->cache->has($this->segmentKey($segmentId))) {
            return;
        }

        $this->cache->put(self::startKey($segmentId), $at, self::KEPT_SECONDS_LIMIT);

        $isAgain = Option::fromValue($this->cache->get(self::endKey($segmentId)))
            ->filter(static fn (array $end): bool => $at >= $end['stoppedAt'])
            ->filterNot(fn (): bool => $this->cache->has(self::tokenKey($segmentId)))
            ->isDefined();

        if ($isAgain) {
            $this->cache->forget(self::endKey($segmentId));
        }
    }

    /**
     * Records when the segment stopped and the code it ended with.
     */
    public function stop(string $segmentId, float $at, int $exitCode): void
    {
        if (! $this->cache->has($this->segmentKey($segmentId))) {
            return;
        }

        $end = [
            'stoppedAt' => $at,
            'exitCode' => $exitCode,
        ];

        $this->cache->put(self::endKey($segmentId), $end, self::KEPT_SECONDS_LIMIT);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function segment(string $segmentId): Option
    {
        $times = $this->timesOf([$segmentId]);

        return Option::fromArraysValue($times, 0);
    }

    /**
     * The times of the segments that are still kept, read from the cache at once.
     *
     * @param  array<string>  $segmentIds
     * @return list<ShellSegmentTime>
     */
    private function timesOf(array $segmentIds): array
    {
        $keys = array_map(
            fn (string $id): array => [
                $this->segmentKey($id),
                self::startKey($id),
                self::endKey($id),
                self::journalKey($id),
            ],
            array_values($segmentIds),
        );

        $kept = $this->cache->many(array_merge(...$keys));
        $times = [];

        foreach ($segmentIds as $segmentId) {
            $record = Option::fromValue($kept[$this->segmentKey($segmentId)] ?? null)
                ->filter(Arr::has(?, self::RECORD_KEYS));

            foreach ($record as $segment) {
                $end = Option::fromValue($kept[self::endKey($segmentId)] ?? null);

                $times[] = new ShellSegmentTime(
                    $segmentId,
                    $segment['callId'],
                    $segment['text'],
                    Option::fromValue($kept[self::startKey($segmentId)] ?? null)->map(floatval(...)),
                    $end->map(static fn (array $found): float => $found['stoppedAt']),
                    $end->map(static fn (array $found): int => $found['exitCode']),
                    $segment['isOfNative'],
                    isset($kept[self::journalKey($segmentId)]),
                );
            }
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
     * The cache key of one segment's record.
     */
    private function segmentKey(string $segmentId): string
    {
        return "shell-call-segment:{$segmentId}";
    }

    /**
     * The cache key of when one segment started.
     */
    private static function startKey(string $segmentId): string
    {
        return "shell-call-segment:{$segmentId}:start";
    }

    /**
     * The cache key of when one segment stopped, and of its exit code.
     */
    private static function endKey(string $segmentId): string
    {
        return "shell-call-segment:{$segmentId}:end";
    }

    /**
     * The cache key of the hash of the token a background process reports with.
     */
    private static function tokenKey(string $segmentId): string
    {
        return "shell-call-segment:{$segmentId}:token";
    }

    /**
     * The cache key of the mark of a segment the journal runs for itself.
     */
    private static function journalKey(string $segmentId): string
    {
        return "shell-call-segment:{$segmentId}:journal";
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
