<?php

declare(strict_types=1);

namespace Domain\Terminals\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Terminals\Enums\MachineAgentState;
use Illuminate\Support\Carbon;

/**
 * A move and the verified snapshot chosen before the source run closes.
 */
final class MachineMoveData extends JournalData
{
    private const int REFUSED_MINUTES = 30;

    /**
     * @param  string  $destinationId
     * @param  string  $requestedAt
     * @param  bool  $useSavedSnapshot
     * @param  Option<string>  $snapshot
     * @param  MachineAgentState  $previousState  what the run returns to when the move ends without it
     * @param  Option<string>  $refusedSince  since when the move has not been possible
     */
    public function __construct(
        public readonly string $destinationId,
        public readonly string $requestedAt,
        public readonly bool $useSavedSnapshot,
        public readonly Option $snapshot = new None(),
        public readonly MachineAgentState $previousState = MachineAgentState::Running,
        public readonly Option $refusedSince = new None(),
    ) {}

    /**
     * The move with its verified snapshot fixed before stopping.
     */
    public function withSnapshot(string $commit): self
    {
        return clone ($this, ['snapshot' => new Some($commit)]);
    }

    /**
     * The move of a run that was in this state when it was asked for.
     */
    public function startingFrom(MachineAgentState $state): self
    {
        return clone ($this, ['previousState' => $state]);
    }

    /**
     * The move noted as not possible now, keeping the time it first was not.
     */
    public function refused(): self
    {
        $since = $this->refusedSince->getOrElse(now()->toIso8601String());

        return clone ($this, ['refusedSince' => new Some($since)]);
    }

    /**
     * The move that is possible again.
     */
    public function accepted(): self
    {
        return clone ($this, ['refusedSince' => new None()]);
    }

    /**
     * Whether the move has not been possible for so long that it is given up.
     */
    public function isRefusedTooLong(): bool
    {
        return $this->refusedSince->filter(self::isLongAgo(...))->isDefined();
    }

    /**
     * Whether a refusal from this time on has lasted as long as a move waits.
     */
    private static function isLongAgo(string $since): bool
    {
        return Carbon::parse($since)->addMinutes(self::REFUSED_MINUTES)->isPast();
    }
}
