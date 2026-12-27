<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Commands;

use Domain\Projects\Commands\UnlinkProjectFolder\UnlinkProjectFolderCommand;
use Domain\Projects\Data\ShownLinkData;
use Domain\Projects\Models\ProjectLink;
use Domain\Projects\Tests\Support\SeedsLinks;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(UnlinkProjectFolderCommand::class)]
final class UnlinkProjectFolderTest extends EngineTestCase
{
    use SeedsLinks;

    public function test_the_link_with_the_folder_ends(): void
    {
        [$project, $code] = $this->waitingProject($this->actor());

        $this->sendReport($project, $code);
        $this->assertTrue($this->linkOf($project)->isLinked());

        $this->dispatch(new UnlinkProjectFolderCommand($project->id, ShownLinkData::ofProject($project->fresh())));

        $linked = $project->fresh()->findLink()->filter(static fn (ProjectLink $link): bool => $link->isLinked());

        $this->assertTrue($linked->isEmpty());
    }

    public function test_a_press_on_a_page_that_shows_an_older_link_leaves_it(): void
    {
        [$project, $code] = $this->waitingProject($this->actor());

        $this->sendReport($project, $code);

        $older = ShownLinkData::new($project->fresh()->linkCodeExpiresAt() - 60);

        $this->dispatch(new UnlinkProjectFolderCommand($project->id, $older));

        $this->assertTrue($this->linkOf($project)->isLinked());
    }
}
