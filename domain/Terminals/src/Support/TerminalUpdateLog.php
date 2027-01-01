<?php

declare(strict_types=1);

namespace Domain\Terminals\Support;

use App\Engine\Options\Option;
use Domain\Terminals\Data\TerminalUpdateData;
use Domain\Terminals\Models\TerminalChat;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Contracts\Cache\Repository;

/**
 * Keeps how the terminal of each run stands with the files of the journal, for as long as it gives signs.
 */
#[Scoped]
final readonly class TerminalUpdateLog
{
    public function __construct(private Repository $cache) {}

    /**
     * Notes how the terminal of the run stands.
     */
    public function note(string $runId, TerminalUpdateData $state): void
    {
        $this->cache->put(self::keyOf($runId), $state->toJson(), now()->addMinutes(TerminalChat::QUIET_MINUTES));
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
     * The cache key of the run's terminal.
     */
    private static function keyOf(string $runId): string
    {
        return "terminal-update:{$runId}";
    }
}
