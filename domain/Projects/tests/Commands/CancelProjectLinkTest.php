<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Commands;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Projects\Commands\UpdateProjectLink\UpdateProjectLinkCommand;
use Domain\Projects\Data\UpdateProjectLinkData;
use Domain\Projects\Enums\ProjectLinkChoice;
use Domain\Projects\Enums\ProjectLinkStatus;
use Domain\Projects\ProjectsApi;
use Domain\Projects\Tests\Support\SeedsLinks;

#[Tests(UpdateProjectLinkCommand::class)]
final class CancelProjectLinkTest extends EngineTestCase
{
    use SeedsLinks;

    public function test_a_cancelled_report_leaves_the_existing_link_with_its_folder_and_key(): void
    {
        $actor = $this->actor();
        [$project, $code] = $this->waitingProject($actor);
        $projects = $this->domain(ProjectsApi::class);

        $this->sendReport($project, $code);

        $this->dispatch(new UpdateProjectLinkCommand($project->id, UpdateProjectLinkData::from(['choice' => ProjectLinkChoice::Confirm])));

        $key = $this->linkOf($project)->key()->get();

        $this->asActor($actor, fn () => $projects->createLink($project->id));
        $this->sendReport($project, $this->linkOf($project)->oneTimeCode()->get(), '/Users/someone/elsewhere');
        $this->dispatch(new UpdateProjectLinkCommand($project->id, UpdateProjectLinkData::from(['choice' => ProjectLinkChoice::Cancel])));

        $link = $this->linkOf($project);

        $this->assertSame(ProjectLinkStatus::Linked, $link->status);
        $this->assertSame('/Users/someone/journal', $link->folder->get());
        $this->assertSame($key, $link->key()->get());
        $this->assertTrue($link->oneTimeCode()->isEmpty());
    }

    public function test_a_cancelled_first_report_links_nothing(): void
    {
        [$project, $code] = $this->waitingProject($this->actor());

        $this->sendReport($project, $code);

        $this->dispatch(new UpdateProjectLinkCommand($project->id, UpdateProjectLinkData::from(['choice' => ProjectLinkChoice::Cancel])));

        $link = $this->linkOf($project);

        $this->assertTrue($link->folder->isEmpty());
        $this->assertTrue($link->key()->isEmpty());
    }

    public function test_a_cancelled_first_report_shows_no_code_that_would_be_refused(): void
    {
        [$project, $code] = $this->waitingProject($this->actor());

        $this->sendReport($project, $code);

        $this->dispatch(new UpdateProjectLinkCommand($project->id, UpdateProjectLinkData::from(['choice' => ProjectLinkChoice::Cancel])));

        $link = $this->linkOf($project);

        $this->assertTrue($link->oneTimeCode()->isEmpty());
        $this->assertFalse($link->pendingCode()->accepts($code));
    }
}
