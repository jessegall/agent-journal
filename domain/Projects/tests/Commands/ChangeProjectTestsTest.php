<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Commands;

use Domain\Projects\Commands\ChangeProjectTests\ChangeProjectTestsCommand;
use Domain\Projects\Data\ChangeProjectTestsData;
use Domain\Projects\Enums\TestsRunOn;
use Domain\Projects\Exceptions\ProjectRefused;
use Domain\Projects\Models\Project;
use Domain\Projects\Tests\Support\SeedsDockerWriters;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ChangeProjectTestsCommand::class)]
final class ChangeProjectTestsTest extends EngineTestCase
{
    use SeedsDockerWriters;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->actor();
    }

    public function test_the_owner_keeps_the_tests_beside_the_agent_and_takes_it_back(): void
    {
        $projectId = $this->checkoutOf($this->dockerWriter())->project_id;

        $this->assertSame(TestsRunOn::YourMachines, Project::query()->findOrFail($projectId)->tests_run_on);

        $this->choose($projectId, TestsRunOn::BesideAgent);

        $this->assertSame(TestsRunOn::BesideAgent, Project::query()->findOrFail($projectId)->tests_run_on);

        $this->choose($projectId, TestsRunOn::YourMachines);

        $this->assertSame(TestsRunOn::YourMachines, Project::query()->findOrFail($projectId)->tests_run_on);
    }

    public function test_an_agent_of_the_owner_and_another_owner_of_the_journal_cannot_choose(): void
    {
        $agent = $this->dockerWriter();
        $projectId = $this->checkoutOf($agent)->project_id;

        $this->asActor($agent, function () use ($projectId): void {
            $this->assertThrows(fn () => $this->choose($projectId, TestsRunOn::BesideAgent), ProjectRefused::class);
        });

        $this->actingOwner();

        $this->assertThrows(fn () => $this->choose($projectId, TestsRunOn::BesideAgent), ProjectRefused::class);

        $this->assertSame(TestsRunOn::YourMachines, Project::query()->findOrFail($projectId)->tests_run_on);
    }

    private function choose(string $projectId, TestsRunOn $runsOn): void
    {
        $this->dispatch(new ChangeProjectTestsCommand($projectId, ChangeProjectTestsData::new($runsOn)));
    }
}
