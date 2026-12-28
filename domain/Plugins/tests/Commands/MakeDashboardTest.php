<?php

declare(strict_types=1);

namespace Domain\Plugins\Tests\Commands;

use Domain\Plugins\Commands\MakeDashboard\MakeDashboardCommand;
use Domain\Plugins\Exceptions\DashboardRefused;
use Domain\Plugins\Jobs\RunDashboard;
use Domain\Plugins\Models\Plugin;
use Domain\Plugins\Tests\Pages\PluginPageTestCase;
use Domain\Plugins\Tests\Support\SeedsDashboards;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Attributes\TestSubject;

#[TestSubject(MakeDashboardCommand::class)]
final class MakeDashboardTest extends PluginPageTestCase
{
    use SeedsDashboards;

    public function test_two_requests_at_once_make_one_dashboard(): void
    {
        Queue::fake();

        $choice = $this->choiceWithDashboard();

        $this->commandPrints('Overview');

        $this->dispatch(new MakeDashboardCommand($choice->pluginId, $choice->id));
        $this->dispatch(new MakeDashboardCommand($choice->pluginId, $choice->id));

        $jobs = Queue::pushed(RunDashboard::class);

        $this->assertCount(2, $jobs);
        $this->assertSame('checks', $jobs->first()->connection);

        foreach ($jobs as $job) {
            $this->app->call([$job, 'handle']);
        }

        $this->assertCount(1, $this->started);
        $this->assertSame(1, Plugin::query()->findOrFail($choice->pluginId)->dashboards()->count());
        $this->assertNull($this->dashboardOf($choice)->requested_at);
    }

    public function test_a_request_while_one_is_being_made_makes_it_once_more(): void
    {
        Queue::fake();

        $choice = $this->choiceWithDashboard();

        $this->commandPrints('Overview');
        $this->dispatch(new MakeDashboardCommand($choice->pluginId, $choice->id));

        $dashboard = $this->dashboardOf($choice);

        $this->assertTrue($dashboard->hold());
        $this->assertFalse($this->dashboardOf($choice)->hold());

        $this->travel(1)->seconds();
        $this->dispatch(new MakeDashboardCommand($choice->pluginId, $choice->id));

        $dashboard->failWith(DashboardRefused::unavailable());

        $this->assertTrue($this->dashboardOf($choice)->hold());
    }
}
