<?php

declare(strict_types=1);

namespace Domain\Integrations\Jobs;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Domains\Attributes\RunEvery;
use Domain\Integrations\Models\RepositoryImport;
use Illuminate\Contracts\Bus\Dispatcher;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Queues the clone of every import that still waits, so a clone a restart stopped goes on.
 */
#[RunEvery(1)]
final class ResumeCloneWork implements BusMessage, ShouldQueue
{
    /**
     * Queues each waiting import's clone; a clone of the same import already queued is not queued twice.
     */
    /**
     * The most rows taken in one round; the rest follows the next round.
     */
    private const int ROUND_LIMIT = 50;

    /**
     * Queues the clone of each import that still waits for it, in one round.
     */
    public function handle(Dispatcher $jobs): void
    {
        foreach (RepositoryImport::query()->waiting()->oldest('id')->limit(self::ROUND_LIMIT)->get() as $import) {
            $jobs->dispatch(new CloneRepository($import->id));
        }
    }
}
