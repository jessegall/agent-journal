<?php

declare(strict_types=1);

namespace Domain\Plugins\Jobs;

use App\Engine\Attributes\RawData;
use App\Engine\Bus\Contracts\Job;
use App\Engine\Options\Option;
use Domain\Plugins\Models\Plugin;
use Domain\Plugins\Models\PluginDashboard;
use Domain\Plugins\Support\PluginToolRunner;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Runs the tool of a button on a dashboard and keeps what it printed.
 */
final class RunDashboardTool implements Job, ShouldQueue
{
    /**
     * Building the image the tool runs in can take minutes: it runs on the workers for checks.
     */
    public string $connection = 'checks';

    /**
     * @param  string  $pluginId
     * @param  string  $dashboardId
     * @param  string  $pressedId  of the time the button was pressed
     * @param  string  $tool  the id of the tool within the plugin
     * @param  array<string, mixed>  $fields
     */
    public function __construct(
        public string $pluginId,
        public string $dashboardId,
        public string $pressedId,
        public string $tool,
        #[RawData('the fields a user filled in on a dashboard')]
        public array $fields,
    ) {}

    /**
     * Runs it, unless the button was stopped meanwhile; what a tool prints after that is not kept either.
     */
    public function handle(PluginToolRunner $runner, Dispatcher $events): void
    {
        $plugins = Plugin::query()->whereKey($this->pluginId);

        $pressed = PluginDashboard::queryUnder($plugins)->whereKey($this->dashboardId)->option()
            ->filter(fn (PluginDashboard $dashboard): bool => $dashboard->isPressedAs($this->pressedId));

        foreach ($pressed as $dashboard) {
            foreach ($dashboard->projectPlugin->toolWith($this->tool) as $tool) {
                $outcome = $runner->outcomeOf($dashboard->projectPlugin, $tool, $this->fields);

                $current = Option::fromValue($dashboard->fresh())
                    ->filter(fn (PluginDashboard $row): bool => $row->isPressedAs($this->pressedId));

                foreach ($current as $held) {
                    $held->endButtonWith($outcome);

                    $events->dispatch($held->changedEvent());
                }
            }
        }
    }
}
