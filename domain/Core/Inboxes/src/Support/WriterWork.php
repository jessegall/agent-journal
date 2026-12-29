<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Support;

use App\Engine\Options\Option;
use App\Engine\Sessions\Contracts\CurrentRun;
use App\Engine\Sessions\Contracts\DriverRunContract;
use App\Engine\Sessions\Contracts\DriverRunStore;
use App\Engine\Sessions\Dto\RunOrigin;
use Illuminate\Container\Attributes\Scoped;

/**
 * Reads what whoever writes a message now works for.
 */
#[Scoped]
final readonly class WriterWork
{
    public function __construct(private CurrentRun $run, private DriverRunStore $runs) {}

    /**
     * Every subject the turn of the writer counts for, what it began with first; empty for a user and for the journal,
     * who work in no turn.
     *
     * @return list<string>
     */
    public function subjects(): array
    {
        return $this->run->origin()
            ->flatMap(fn (RunOrigin $origin): Option => $this->runs->findById($origin->runId))
            ->map(static fn (DriverRunContract $run): array => $run->subjects())
            ->getOrElse([]);
    }
}
