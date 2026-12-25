<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Support;

use App\Engine\Options\Option;
use App\Engine\Sessions\Contracts\CurrentRun;
use App\Engine\Sessions\Dto\RunOrigin;
use App\Engine\Sessions\Models\DriverRun;

/**
 * Reads what whoever writes a message now works for.
 */
final readonly class WriterWork
{
    public function __construct(private CurrentRun $run) {}

    /**
     * Every subject the turn of the writer counts for, what it began with first; empty for a user and for the journal,
     * who work in no turn.
     *
     * @return list<string>
     */
    public function subjects(): array
    {
        return $this->run->origin()
            ->flatMap(static fn (RunOrigin $origin): Option => DriverRun::findById($origin->runId))
            ->map(static fn (DriverRun $run): array => $run->subjects())
            ->getOrElse([]);
    }
}
