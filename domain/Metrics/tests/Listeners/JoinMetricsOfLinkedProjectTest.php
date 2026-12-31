<?php

declare(strict_types=1);

namespace Domain\Metrics\Tests\Listeners;

use Domain\Metrics\Listeners\JoinMetricsOfLinkedProject;
use Domain\Metrics\Tests\Support\SeedsMetrics;
use Domain\Projects\Events\ProjectFolderLinked;
use Domain\Projects\Models\Project;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\EngineTestCase;

#[TestSubject(JoinMetricsOfLinkedProject::class)]
final class JoinMetricsOfLinkedProjectTest extends EngineTestCase
{
    use SeedsMetrics;

    #[WritesRecords('a joined project, which would bring its own event before the test does')]
    public function test_the_metrics_of_a_project_follow_it_into_the_one_that_holds_its_folder(): void
    {
        $this->actor();

        $holding = $this->workInProject('Stock');
        $joined = $this->workInProject();

        $this->store(['metric' => 'Visitors', 'value' => 98]);

        Project::query()->whereKey($joined->id)->update(['joined_project_id' => $holding->id]);

        $this->app->make(JoinMetricsOfLinkedProject::class)->handle(new ProjectFolderLinked($joined->id, $joined->number));

        $this->assertSame($holding->id, $this->metric('Visitors')->project_id->get());
    }
}
