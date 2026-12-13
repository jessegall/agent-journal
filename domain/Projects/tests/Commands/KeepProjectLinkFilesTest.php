<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Commands;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Projects\Commands\ConfirmProjectLink\ConfirmProjectLinkCommand;
use Domain\Projects\Commands\KeepProjectLinkFiles\KeepProjectLinkFilesCommand;
use Domain\Projects\Exceptions\ProjectRefused;
use Domain\Projects\Tests\Support\SeedsLinks;

#[Tests(KeepProjectLinkFilesCommand::class)]
final class KeepProjectLinkFilesTest extends EngineTestCase
{
    use SeedsLinks;

    public function test_a_linked_folder_keeps_its_files_on_its_machine(): void
    {
        [$project, $code] = $this->waitingProject($this->actor());

        $this->sendReport($project, $code);

        $this->dispatch(new ConfirmProjectLinkCommand($project->id));
        $this->dispatch(new KeepProjectLinkFilesCommand($project->id));

        $link = $this->linkOf($project);

        $this->assertTrue($link->keeps_files);
        $this->assertTrue($link->machine->isDefined());
    }

    public function test_a_link_without_a_folder_keeps_nothing(): void
    {
        [$project] = $this->waitingProject($this->actor());

        $this->expectException(ProjectRefused::class);

        $this->dispatch(new KeepProjectLinkFilesCommand($project->id));
    }
}
