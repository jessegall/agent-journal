<?php

declare(strict_types=1);

namespace Domain\Demos\Jobs;

use App\Engine\Bus\Contracts\Job;
use Domain\Demos\Support\DemoRuntime;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Fetches the image demos run on into the agents' Docker, on the worker for long jobs.
 */
final class InstallDemoRuntime implements Job, ShouldBeUnique, ShouldQueue
{
    private const int SECONDS_LIMIT = 600;

    public string $connection = 'long';

    public int $tries = 1;

    public int $uniqueFor = self::SECONDS_LIMIT;

    /**
     * Fetches it unless it is there.
     */
    public function handle(DemoRuntime $runtime): void
    {
        $runtime->install(self::SECONDS_LIMIT);
    }
}
