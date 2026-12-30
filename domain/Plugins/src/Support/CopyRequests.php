<?php

declare(strict_types=1);

namespace Domain\Plugins\Support;

use App\Engine\Options\Option;
use Domain\Plugins\Dto\PendingCopy;
use Illuminate\Contracts\Cache\Repository;

/**
 * Keeps the calls that wait for the files of a copy, each by the process that sends them, for a while.
 */
final readonly class CopyRequests
{
    /**
     * How long a machine has to send the files, in seconds.
     */
    private const int KEPT_SECONDS = 900;

    public function __construct(private Repository $cache) {}

    /**
     * Keeps the call the process sends the files for.
     */
    public function keep(string $processId, PendingCopy $call): void
    {
        $this->cache->put(self::keyOf($processId), $call, self::KEPT_SECONDS);
    }

    /**
     * Whether a call waits for the files of the process.
     */
    public function isAwaited(string $processId): bool
    {
        return $this->cache->has(self::keyOf($processId));
    }

    /**
     * The call of the process, which then waits no longer; none when it did not wait.
     *
     * @param  string  $processId
     * @return Option<PendingCopy>
     */
    public function take(string $processId): Option
    {
        return Option::fromValue($this->cache->pull(self::keyOf($processId)));
    }

    /**
     * Where the call of the process is kept.
     */
    private static function keyOf(string $processId): string
    {
        return "plugins.copy.{$processId}";
    }
}
