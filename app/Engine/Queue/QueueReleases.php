<?php

declare(strict_types=1);

namespace App\Engine\Queue;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use Carbon\CarbonImmutable;
use Illuminate\Redis\Connections\Connection;
use Illuminate\Support\Arr;

/**
 * The releases of the journal in the order they came, so a worker never runs a job a later release queued, which it may
 * not be able to read.
 */
final readonly class QueueReleases
{
    /**
     * The set of releases, each with the moment it was first seen.
     */
    private const string KEY = 'journal:releases';

    /**
     * After how long a job runs on whatever takes it, so a journal put back to an earlier release keeps no job for good.
     */
    private const int SECONDS_KEPT = 600;

    /**
     * Notes a release with the moment it is first seen.
     */
    private const string NOTE = "return redis.call('zadd', KEYS[1], 'NX', ARGV[1], ARGV[2])";

    /**
     * Notes the release of this program, and says whether the other one came after it; one never noted did.
     */
    private const string IS_LATER = <<<'LUA'
        redis.call('zadd', KEYS[1], 'NX', ARGV[1], ARGV[2])
        local theirs = redis.call('zscore', KEYS[1], ARGV[3])
        if not theirs or tonumber(theirs) > tonumber(redis.call('zscore', KEYS[1], ARGV[2])) then
            return 1
        end
        return 0
        LUA;

    /**
     * @param  Option<string>  $release  the commit this program was started on
     */
    public function __construct(private Option $release = new None()) {}

    /**
     * What the payload of a queued job gets: the release that queued it.
     *
     * @param  Connection  $redis
     * @return array<string, string>
     */
    public function markOf(Connection $redis): array
    {
        $this->note($redis);

        foreach ($this->release as $release) {
            return ['release' => $release];
        }

        return [];
    }

    /**
     * Notes the release of this program among the releases, when it was not noted before.
     */
    public function note(Connection $redis): void
    {
        foreach ($this->release as $release) {
            $redis->command('eval', [self::NOTE, [self::KEY, self::now(), $release], 1]);
        }
    }

    /**
     * Whether a release later than that of this program queued the job, a short while ago.
     */
    public function isOfLater(Connection $redis, string $payload): bool
    {
        $job = json_decode($payload, true);
        $theirs = Arr::get($job, 'release');
        $isFresh = Arr::integer($job, 'createdAt', 0) > CarbonImmutable::now()->getTimestamp() - self::SECONDS_KEPT;

        foreach ($this->release as $release) {
            return $theirs !== null && $theirs !== $release && $isFresh
                && (bool) $redis->command('eval', [self::IS_LATER, [self::KEY, self::now(), $release, $theirs], 1]);
        }

        return false;
    }

    /**
     * The present moment in milliseconds, by which the releases are ordered.
     */
    private static function now(): int
    {
        return (int) CarbonImmutable::now()->getPreciseTimestamp(3);
    }
}
