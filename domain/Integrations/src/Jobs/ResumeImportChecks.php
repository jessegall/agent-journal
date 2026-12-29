<?php

declare(strict_types=1);

namespace Domain\Integrations\Jobs;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\Attributes\RunEvery;
use Domain\Integrations\Commands\ResumeImportCheck\ResumeImportCheckCommand;
use Domain\Integrations\Models\RepositoryImport;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Carbon;

/**
 * Picks up the checks of imports that stopped without an end.
 */
#[RunEvery(1)]
final class ResumeImportChecks implements BusMessage, ShouldQueue
{
    /**
     * How long, in minutes, a check may take before it counts as stopped.
     */
    private const int STOPPED_MINUTES_LIMIT = 5;

    /**
     * The most checks picked up in one round; the rest follows the next round.
     */
    private const int ROUND_LIMIT = 20;

    /**
     * Resumes each stopped check.
     */
    public function handle(CommandBus $commands): void
    {
        $stopped = RepositoryImport::query()
            ->uncheckedSince(Carbon::now()->subMinutes(self::STOPPED_MINUTES_LIMIT))
            ->oldest('updated_at')
            ->limit(self::ROUND_LIMIT)
            ->get();

        foreach ($stopped as $import) {
            $commands->dispatch(new ResumeImportCheckCommand($import->id));
        }
    }
}
