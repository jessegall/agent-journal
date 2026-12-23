<?php

declare(strict_types=1);

namespace App\Mcp;

use App\Engine\Options\Option;
use App\Engine\Sessions\Contracts\CurrentRun;
use App\Engine\Sessions\Dto\RunOrigin;
use Illuminate\Contracts\Cache\Repository;

/**
 * Notifies a running session once that the journal's tools changed since it read their list, such as after an update,
 * so it reads the list again and needs no restart.
 */
final class ToolListNotice
{
    /**
     * The message that has a client read the list of tools again.
     */
    public const string METHOD = 'notifications/tools/list_changed';

    /**
     * How long the list a session read is remembered.
     */
    private const int DAYS = 30;

    /**
     * The short value of each list of tools, made once per worker, as building every tool takes longer than most calls.
     *
     * @var array<string, string>
     */
    private static array $digests = [];

    public function __construct(
        private readonly Repository $cache,
        private readonly CurrentRun $run,
        private readonly ToolIndex $index,
    ) {}

    /**
     * Remembers that the session of the request read the list of tools as it is now.
     */
    public function rememberRead(): void
    {
        foreach ($this->sessionKey() as $key) {
            $this->cache->put($key, $this->digest(), now()->addDays(self::DAYS));
        }
    }

    /**
     * Whether the session of the request read another list than there is now and was not notified yet; it counts as
     * notified from here on.
     */
    public function isDue(): bool
    {
        foreach ($this->sessionKey() as $key) {
            $readDigest = Option::fromValue($this->cache->get($key));

            if ($readDigest->select($this->digest())->isDefined()) {
                return false;
            }

            $this->rememberRead();

            return $readDigest->isDefined();
        }

        return false;
    }

    /**
     * Where the list the session read is remembered; none for a request of no run.
     *
     * @return Option<string>
     */
    private function sessionKey(): Option
    {
        return $this->run->origin()->map(static fn (RunOrigin $origin): string => "mcp-tools-read:{$origin->runId}");
    }

    /**
     * What an agent reads about every tool, as one short value.
     */
    private function digest(): string
    {
        $classes = $this->index->classes();

        return self::$digests[implode('|', $classes)] ??= hash('sha256', json_encode(
            array_map(static fn (string $class): array => app($class)->toArray(), $classes),
            JSON_THROW_ON_ERROR,
        ));
    }
}
