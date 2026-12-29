<?php

declare(strict_types=1);

namespace Domain\Terminals\Support;

use App\Engine\Options\Option;
use Domain\Terminals\Data\TerminalUpdateData;
use Domain\Terminals\Enums\UpdateFailure;
use Domain\Terminals\Models\TerminalChat;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Container\Attributes\Scoped;

/**
 * Keeps how the terminal of each run stands with the files of the journal, for as long as it gives signs, and why one did
 * not start again.
 */
#[Scoped]
final readonly class TerminalUpdateLog
{
    /**
     * The minutes a terminal may be behind before its chat says so.
     */
    public const int LATE_MINUTES = 10;

    public function __construct(private Repository $cache) {}

    /**
     * Notes how the terminal of the run stands, and since when it is behind.
     */
    public function note(string $runId, TerminalUpdateData $state): void
    {
        $this->cache->put(self::keyOf($runId), $state->toJson(), now()->addMinutes(TerminalChat::QUIET_MINUTES));

        if ($state->isBehind()) {
            $this->cache->add(self::behindKeyOf($runId), now()->getTimestamp(), now()->addWeek());
        } else {
            $this->cache->forget(self::behindKeyOf($runId));
        }
    }

    /**
     * Whether the terminal of the run has been behind for longer than it may be.
     */
    public function isLate(string $runId): bool
    {
        $since = $this->cache->get(self::behindKeyOf($runId));

        return $since !== null && $since < now()->subMinutes(self::LATE_MINUTES)->getTimestamp();
    }

    /**
     * How the terminal of the run stands, as of its last sign; none for a quiet one.
     *
     * @param  string  $runId
     * @return Option<TerminalUpdateData>
     */
    public function stateOf(string $runId): Option
    {
        return Option::fromValue($this->cache->get(self::keyOf($runId)))->map(TerminalUpdateData::from(?));
    }

    /**
     * Whether the terminal of the run stands as at its last sign, which is then kept for longer.
     */
    public function hasRenewed(string $runId, TerminalUpdateData $state): bool
    {
        if ($this->cache->get(self::keyOf($runId)) !== $state->toJson()) {
            return false;
        }

        $this->note($runId, $state);

        return true;
    }

    /**
     * Notes why the terminal of the run did not start again.
     */
    public function noteFailedRestart(string $runId, UpdateFailure $failure): void
    {
        $this->cache->put(self::restartKeyOf($runId), $failure->value, now()->addDay());
    }

    /**
     * Why the terminal of the run did not start again; none when it did, or was not to.
     *
     * @param  string  $runId
     * @return Option<UpdateFailure>
     */
    public function failedRestartOf(string $runId): Option
    {
        return Option::fromValue($this->cache->get(self::restartKeyOf($runId)))->map(UpdateFailure::from(...));
    }

    /**
     * The cache key of the run's terminal.
     */
    private static function keyOf(string $runId): string
    {
        return "terminal-update:{$runId}";
    }

    /**
     * The cache key of the moment the run's terminal fell behind.
     */
    private static function behindKeyOf(string $runId): string
    {
        return "terminal-behind-since:{$runId}";
    }

    /**
     * The cache key of the restart of the run's terminal that failed.
     */
    private static function restartKeyOf(string $runId): string
    {
        return "terminal-restart-failure:{$runId}";
    }
}
