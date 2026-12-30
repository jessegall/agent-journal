<?php

declare(strict_types=1);

namespace App\Engine\Shell\Overview;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Overview\Contracts\OverviewSection;
use App\Engine\Overview\ShortList;
use App\Engine\Shell\Models\Process;
use Override;

/**
 * The processes of an agent that run or wait in the line, in its overview.
 */
final readonly class ProcessOverviewSection implements OverviewSection
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function heading(): string
    {
        return __('core.overview.processes');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function priority(): int
    {
        return 600;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function linesFor(Actor $actor): array
    {
        $pending = Process::query()->forActor($actor->actorId())->startedByTool()->pendingInBackground()->oldest('id');

        return ShortList::ofQuery($pending, self::lineOf(...), 'core.overview.processes_left_out');
    }

    /**
     * The line that shows the process.
     */
    private static function lineOf(Process $process): string
    {
        $state = $process->isWaiting() ? 'waiting' : $process->status->value;

        return __("core.overview.process.{$state}", [
            'number' => $process->number->getOrElse($process->id),
            'id' => $process->id,
            'name' => $process->name->getOrElse($process->command),
            'since' => $process->waiting_since
                ->orElse($process->started_at)
                ->getOrElse((string) $process->created_at),
        ]);
    }
}
