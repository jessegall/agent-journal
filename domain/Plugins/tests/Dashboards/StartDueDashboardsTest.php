<?php

declare(strict_types=1);

namespace Domain\Plugins\Tests\Dashboards;

use Domain\Plugins\Commands\MakeDashboard\MakeDashboardCommand;
use Domain\Plugins\Jobs\RunDashboard;
use Domain\Plugins\Jobs\StartDueDashboards;
use Domain\Plugins\Tests\Pages\PluginPageTestCase;
use Domain\Plugins\Tests\Support\SeedsDashboards;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Attributes\TestSubject;

#[TestSubject(StartDueDashboards::class)]
final class StartDueDashboardsTest extends PluginPageTestCase
{
    use SeedsDashboards;

    public function test_a_dashboard_is_made_again_once_its_minutes_have_passed(): void
    {
        $this->choiceWithDashboard(['everyMinutes' => 60]);
        $this->commandPrints('Overview');

        $this->makeDue();
        $this->assertCount(1, $this->started);

        $this->travel(59)->minutes();
        $this->makeDue();
        $this->assertCount(1, $this->started);

        $this->travel(2)->minutes();
        $this->makeDue();
        $this->assertCount(2, $this->started);
    }

    public function test_a_dashboard_without_minutes_is_not_made_by_itself_unless_a_worker_left_it(): void
    {
        $choice = $this->choiceWithDashboard();

        $this->commandPrints('Overview');
        $this->makeDue();
        $this->assertCount(0, $this->started);

        Queue::fake();

        $this->dispatch(new MakeDashboardCommand($choice->pluginId, $choice->id));
        $this->assertTrue($this->dashboardOf($choice)->hold());

        $this->makeDue();
        Queue::assertPushed(RunDashboard::class, 1);

        $this->travel(16)->minutes();
        $this->makeDue();
        Queue::assertPushed(RunDashboard::class, 2);
    }

    /**
     * Makes what is due, as the journal does every few minutes.
     */
    private function makeDue(): void
    {
        $this->app->call([new StartDueDashboards(), 'handle']);
    }
}
