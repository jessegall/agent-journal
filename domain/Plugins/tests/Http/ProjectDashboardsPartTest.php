<?php

declare(strict_types=1);

namespace Domain\Plugins\Tests\Http;

use Domain\Plugins\Http\ProjectDashboardsPart;
use Domain\Plugins\Tests\Pages\PluginPageTestCase;
use Domain\Plugins\Tests\Support\SeedsDashboards;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;

#[TestSubject(ProjectDashboardsPart::class)]
final class ProjectDashboardsPartTest extends PluginPageTestCase
{
    use SeedsDashboards;

    public function test_the_page_of_a_project_leads_to_the_dashboard_of_each_plugin_that_has_one(): void
    {
        $choice = $this->choiceWithDashboard();

        $this->get(route('projects.show', $choice->projectId))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->has('sections.tabs', 1)
                ->where('sections.tabs.0.href', route(
                    'plugins.dashboards.show',
                    [$choice->projectId, $choice->pluginId],
                ))
                ->etc());
    }
}
