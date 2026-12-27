<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Commands;

use Domain\Projects\Commands\KeepLinkedFiles\KeepLinkedFilesCommand;
use Domain\Projects\Data\ShownLinkData;
use Domain\Projects\Exceptions\ProjectRefused;
use Domain\Projects\Tests\Support\SeedsLinks;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(KeepLinkedFilesCommand::class)]
final class KeepLinkedFilesTest extends EngineTestCase
{
    use SeedsLinks;

    public function test_a_linked_folder_keeps_its_files_on_its_machine(): void
    {
        [$project, $code] = $this->waitingProject($this->actor());

        $this->sendReport($project, $code);

        $this->dispatch(new KeepLinkedFilesCommand($project->id, ShownLinkData::ofProject($project->fresh())));

        $link = $this->linkOf($project);

        $this->assertTrue($link->keeps_files);
        $this->assertTrue($link->machine->isDefined());
    }

    public function test_a_press_on_a_page_that_shows_an_older_link_changes_nothing(): void
    {
        [$project, $code] = $this->waitingProject($this->actor());

        $this->sendReport($project, $code);

        $older = ShownLinkData::new($project->fresh()->linkCodeExpiresAt() - 60);

        $this->dispatch(new KeepLinkedFilesCommand($project->id, $older));

        $this->assertFalse($this->linkOf($project)->keeps_files);
    }

    public function test_a_link_without_a_folder_keeps_nothing(): void
    {
        [$project] = $this->waitingProject($this->actor());

        $this->expectException(ProjectRefused::class);

        $this->dispatch(new KeepLinkedFilesCommand($project->id, ShownLinkData::ofProject($project->fresh())));
    }
}
