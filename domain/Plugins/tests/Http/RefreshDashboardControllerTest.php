<?php

declare(strict_types=1);

namespace Domain\Plugins\Tests\Http;

use Domain\Plugins\Http\Controllers\RefreshDashboardController;
use Domain\Plugins\Jobs\RunDashboard;
use Domain\Plugins\Tests\Pages\PluginPageTestCase;
use Domain\Plugins\Tests\Support\SeedsDashboards;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Attributes\TestSubject;

#[TestSubject(RefreshDashboardController::class)]
final class RefreshDashboardControllerTest extends PluginPageTestCase
{
    use SeedsDashboards;

    public function test_an_owner_has_the_dashboard_made_again_and_stays_on_the_page(): void
    {
        $choice = $this->choiceWithDashboard();

        Queue::fake();

        $page = route('plugins.dashboards.show', [$choice->projectId, $choice->pluginId]);

        $this->from($page)
            ->post(route('plugins.dashboards.store', [$choice->pluginId, $choice->projectId]))
            ->assertRedirect($page);

        Queue::assertPushed(RunDashboard::class);
    }

    public function test_someone_who_does_not_own_the_journal_makes_nothing(): void
    {
        $choice = $this->choiceWithDashboard();

        Queue::fake();

        $this->assertHiddenFromOthers([], [
            route('plugins.dashboards.store', [$choice->pluginId, $choice->projectId]),
        ]);

        Queue::assertNothingPushed();
    }
}
