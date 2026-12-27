<?php

declare(strict_types=1);

namespace Domain\Terminals\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;

/**
 * A move and the verified snapshot chosen before the source run closes.
 */
final class MachineMoveData extends JournalData
{
    /**
     * @param  string  $destinationId
     * @param  string  $requestedAt
     * @param  bool  $useSavedSnapshot
     * @param  Option<string>  $snapshot
     */
    public function __construct(
        public readonly string $destinationId,
        public readonly string $requestedAt,
        public readonly bool $useSavedSnapshot,
        public readonly Option $snapshot = new None(),
    ) {}

    /**
     * The move with its verified snapshot fixed before stopping.
     */
    public function withSnapshot(string $commit): self
    {
        return clone ($this, ['snapshot' => new Some($commit)]);
    }
}
