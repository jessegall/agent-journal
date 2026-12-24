<?php

declare(strict_types=1);

namespace Domain\Plugins\Jobs;

use App\Engine\Bus\Contracts\Job;
use Domain\Plugins\Dashboards\DashboardCommandRunner;
use Domain\Plugins\Exceptions\DashboardRefused;
use Domain\Plugins\Models\Plugin;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Makes a dashboard that is wanted, and once more when another was requested meanwhile.
 */
final class RunDashboard implements Job, ShouldQueue
{
    /**
     * Building the image the command runs on can take minutes: it runs on the worker for long jobs.
     */
    public string $connection = 'long';

    public function __construct(public string $pluginId, public string $dashboardId) {}

    /**
     * Makes it, unless another worker does so already. The last good one stays when it fails.
     */
    public function handle(DashboardCommandRunner $runner, Dispatcher $events): void
    {
        $dashboard = Plugin::query()->findOrFail($this->pluginId)->dashboards()->findOrFail($this->dashboardId);

        while ($dashboard->hold()) {
            try {
                $dashboard->keep($runner->run($dashboard->projectPlugin));
            } catch (DashboardRefused $refused) {
                $dashboard->failWith($refused);
            }

            $events->dispatch($dashboard->changedEvent());
        }
    }
}
