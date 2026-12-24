<?php

declare(strict_types=1);

namespace App\Engine\Shell;

use App\Engine\Shell\Data\EndedLeftCommandData;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Cache\Repository;

/**
 * The commands that were left in containers and ended there in the last hour, the oldest first.
 */
final readonly class LeftCommandHistory
{
    /**
     * How long a command stays among them, in seconds.
     */
    private const int KEPT_SECONDS = 3600;

    /**
     * The most of them that are kept.
     */
    private const int COUNT_LIMIT = 200;

    private const string KEY = 'shell.left-commands';

    public function __construct(private Repository $cache) {}

    /**
     * Puts the command among them.
     */
    public function add(EndedLeftCommandData $command): void
    {
        $commands = [...$this->all(), $command];
        $values = array_map(static fn (EndedLeftCommandData $kept): array => $kept->toArray(), $commands);

        $this->cache->put(self::KEY, array_slice($values, -self::COUNT_LIMIT), self::KEPT_SECONDS);
    }

    /**
     * The commands of the last hour.
     *
     * @return list<EndedLeftCommandData>
     */
    public function all(): array
    {
        $since = CarbonImmutable::now()->getTimestamp() - self::KEPT_SECONDS;
        $commands = EndedLeftCommandData::collect((array) $this->cache->get(self::KEY, []));

        $recent = array_filter($commands, static fn (EndedLeftCommandData $kept): bool => $kept->endedAt > $since);

        return array_values($recent);
    }
}
