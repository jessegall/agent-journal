<?php

declare(strict_types=1);

namespace Domain\Plugins\Jobs;

use App\Engine\Bus\Contracts\Job;
use App\Engine\Options\Option;
use Domain\Plugins\Dashboards\Dashboard;
use Domain\Plugins\Dashboards\DashboardCommandRunner;
use Domain\Plugins\Exceptions\DashboardRefused;
use Domain\Plugins\Models\Plugin;
use Domain\Plugins\Models\PluginDashboard;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Makes a dashboard that is wanted, and once more when another was requested meanwhile.
 */
final class RunDashboard implements Job, ShouldQueue
{
    /**
     * Building the image the command runs on can take minutes: it runs on the workers for checks.
     */
    public string $connection = 'checks';

    public function __construct(public string $pluginId, public string $dashboardId) {}

    /**
     * Makes it, unless another worker does so already. The last good one stays when it fails.
     */
    public function handle(DashboardCommandRunner $runner, Dispatcher $events): void
    {
        $plugins = Plugin::query()->whereKey($this->pluginId);
        $found = PluginDashboard::queryUnder($plugins)->whereKey($this->dashboardId)->option();

        foreach ($found as $dashboard) {
            while ($dashboard->hold()) {
                $result = $this->resultOf($runner, $dashboard);
                $current = Option::fromValue($dashboard->fresh());

                if ($current->isEmpty()) {
                    return;
                }

                $dashboard = $current->get();

                if ($result instanceof DashboardRefused) {
                    $dashboard->failWith($result);
                } else {
                    $dashboard->keep($result);
                }

                $events->dispatch($dashboard->changedEvent());
            }
        }
    }

    /**
     * The new dashboard or the reason the plugin could not make it.
     */
    private function resultOf(DashboardCommandRunner $runner, PluginDashboard $dashboard): Dashboard|DashboardRefused
    {
        try {
            return $runner->run($dashboard->projectPlugin);
        } catch (DashboardRefused $refused) {
            return $refused;
        }
    }
}
