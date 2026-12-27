<?php

declare(strict_types=1);

namespace Domain\Plugins\Tests\Dashboards;

use App\Engine\Options\None;
use App\Engine\Options\Some;
use Domain\Plugins\Dashboards\DashboardInputBuilder;
use Domain\Plugins\Tests\Pages\PluginPageTestCase;
use Domain\Plugins\Tests\Support\SeedsDashboards;
use Domain\Projects\Models\Project;
use Tests\Support\Attributes\TestSubject;

#[TestSubject(DashboardInputBuilder::class)]
final class DashboardInputBuilderTest extends PluginPageTestCase
{
    use SeedsDashboards;

    public function test_a_command_reads_the_name_of_the_project_and_its_newest_findings(): void
    {
        $choice = $this->choiceWithDashboard();
        $builder = $this->app->make(DashboardInputBuilder::class);

        $run = $this->checkRunOf($choice, ['state' => 'findings', 'files_checked' => 12], [
            ['path' => 'src/Order.php', 'line' => 11, 'rule' => 'long-line', 'text' => '130 characters'],
        ]);

        $input = $builder->inputFor($this->storedChoice($choice), new Some($run));

        $this->assertSame(Project::query()->findOrFail($choice->projectId)->name, $input['project']);
        $this->assertSame(12, $input['check']['files']);

        $this->assertSame([
            [
                'rule' => 'long-line',
                'path' => 'src/Order.php',
                'line' => 11,
                'text' => '130 characters',
                'isNew' => false,
            ],
        ], $input['check']['findings']);

        $this->assertEquals((object) [], $input['kept']);

        $this->assertNull($builder->inputFor($this->storedChoice($choice), new None())['check']);
    }
}
