<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Listeners;

use Domain\Projects\Commands\UnlinkProjectFolder\UnlinkProjectFolderCommand;
use Domain\Projects\Data\ShownLinkData;
use Domain\Projects\Models\Project;
use Domain\Terminals\Listeners\ForgetStartsOfUnlinkedProject;
use Domain\Terminals\Tests\Concerns\TakesStarts;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ForgetStartsOfUnlinkedProject::class)]
final class ForgetStartsOfUnlinkedProjectTest extends EngineTestCase
{
    use TakesStarts;

    public function test_unlinking_the_folder_ends_the_start_that_waited(): void
    {
        [, $chat] = $this->waitingChat();
        $project = Project::query()->findOrFail($chat->project_id);

        $this->dispatch(new UnlinkProjectFolderCommand($project->id, ShownLinkData::ofProject($project)));

        $this->assertTrue($chat->fresh()->start_wanted_since->isEmpty());
    }
}
