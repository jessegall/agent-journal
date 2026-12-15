<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Commands;

use App\Engine\Testing\Attributes\CommandTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Projects\Commands\UpdateProjectLink\UpdateProjectLinkCommand;
use Domain\Projects\Enums\ProjectLinkChoice;
use Domain\Projects\Exceptions\ProjectRefused;
use Domain\Projects\Tests\Support\ChoosesLinkActions;
use Domain\Projects\Tests\Support\SeedsLinks;

#[CommandTest(UpdateProjectLinkCommand::class)]
final class UpdateProjectLinkCommandTest extends EngineTestCase
{
    use ChoosesLinkActions;
    use SeedsLinks;

    public function test_a_linked_folder_keeps_its_files_on_its_machine(): void
    {
        [$project, $code] = $this->waitingProject($this->actor());

        $this->sendReport($project, $code);

        $this->dispatch($this->linkChoice($project->id, ProjectLinkChoice::Confirm));
        $this->dispatch($this->linkChoice($project->id, ProjectLinkChoice::KeepFiles));

        $link = $this->linkOf($project);

        $this->assertTrue($link->keeps_files);
        $this->assertTrue($link->machine->isDefined());
    }

    public function test_a_link_without_a_folder_keeps_nothing(): void
    {
        [$project] = $this->waitingProject($this->actor());

        $this->expectException(ProjectRefused::class);

        $this->dispatch($this->linkChoice($project->id, ProjectLinkChoice::KeepFiles));
    }
}
