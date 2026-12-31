<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Commands;

use Domain\Projects\Commands\NoteMissingPrograms\NoteMissingProgramsCommand;
use Domain\Projects\Events\ProjectLinkProgramsMissing;
use Domain\Projects\Exceptions\ProjectRefused;
use Domain\Projects\Tests\Support\SeedsLinks;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(NoteMissingProgramsCommand::class)]
final class NoteMissingProgramsTest extends EngineTestCase
{
    use SeedsLinks;

    public function test_it_is_noted_on_a_linked_folder(): void
    {
        $project = $this->linkedProject();

        $this->recordEvents();

        $this->dispatch(new NoteMissingProgramsCommand($project->id));

        $this->assertTrue($this->linkOf($project)->programs_missing_at->isDefined());
        $this->assertRaised(ProjectLinkProgramsMissing::class);
    }

    public function test_it_is_refused_for_a_folder_that_is_not_linked(): void
    {
        [$project] = $this->waitingProject($this->actor());

        $this->expectExceptionObject(ProjectRefused::notLinked());

        $this->dispatch(new NoteMissingProgramsCommand($project->id));
    }
}
