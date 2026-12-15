<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Commands;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Projects\Commands\UpdateProjectLink\UpdateProjectLinkCommand;
use Domain\Projects\Data\UpdateProjectLinkData;
use Domain\Projects\Enums\ProjectLinkChoice;
use Domain\Projects\Enums\ProjectLinkStatus;
use Domain\Projects\Exceptions\ProjectRefused;
use Domain\Projects\ProjectsApi;
use Domain\Projects\Tests\Support\SeedsLinks;

#[Tests(UpdateProjectLinkCommand::class)]
final class ConfirmProjectLinkTest extends EngineTestCase
{
    use SeedsLinks;

    public function test_a_confirmed_folder_is_linked_with_a_new_key(): void
    {
        [$project, $code] = $this->waitingProject($this->actor());

        $this->sendReport($project, $code);

        $this->dispatch(new UpdateProjectLinkCommand($project->id, UpdateProjectLinkData::from(['choice' => ProjectLinkChoice::Confirm])));

        $link = $this->linkOf($project);
        $found = $this->domain(ProjectsApi::class)->findByLinkKey($link->key()->get());

        $this->assertSame('/Users/someone/journal', $link->folder->get());
        $this->assertSame('git@example.com:someone/journal.git', $link->remote->get());
        $this->assertSame($project->id, $found->get()->id);
    }

    public function test_a_project_made_without_a_folder_takes_the_folder_and_name_of_its_first_link(): void
    {
        [$project, $code] = $this->waitingProject($this->actor(), '');

        $this->sendReport($project, $code, '/Users/someone/site');

        $this->dispatch(new UpdateProjectLinkCommand($project->id, UpdateProjectLinkData::from(['choice' => ProjectLinkChoice::Confirm])));

        $linked = $project->fresh();

        $this->assertSame(['site', '/Users/someone/site'], [$linked->name, $linked->folderLocation()->get()]);
    }

    public function test_a_new_folder_replaces_the_key_of_the_old_one_only_once_confirmed(): void
    {
        $actor = $this->actor();
        [$project, $code] = $this->waitingProject($actor);
        $projects = $this->domain(ProjectsApi::class);

        $this->sendReport($project, $code);

        $this->dispatch(new UpdateProjectLinkCommand($project->id, UpdateProjectLinkData::from(['choice' => ProjectLinkChoice::Confirm])));

        $oldKey = $this->linkOf($project)->key()->get();

        $this->asActor($actor, fn () => $projects->createLink($project->id));

        $this->assertSame($project->id, $projects->findByLinkKey($oldKey)->get()->id);

        $this->travel(2)->seconds();
        $this->sendReport($project, $this->linkOf($project)->oneTimeCode()->get(), '/Users/someone/moved');
        $this->dispatch(new UpdateProjectLinkCommand($project->id, UpdateProjectLinkData::from(['choice' => ProjectLinkChoice::Confirm])));

        $newKey = $this->linkOf($project)->key()->get();

        $this->assertNotSame($oldKey, $newKey);
        $this->assertTrue($projects->findByLinkKey($oldKey)->isEmpty());
    }

    public function test_a_link_without_a_report_is_refused(): void
    {
        [$project] = $this->waitingProject($this->actor());

        $this->expectExceptionObject(ProjectRefused::nothingReported());

        $this->dispatch(new UpdateProjectLinkCommand($project->id, UpdateProjectLinkData::from(['choice' => ProjectLinkChoice::Confirm])));
    }

    public function test_a_press_on_a_link_the_page_no_longer_shows_changes_nothing(): void
    {
        $actor = $this->actor();
        [$project, $code] = $this->waitingProject($actor);

        $this->sendReport($project, $code);

        $shown = $this->linkOf($project)->code_expires_at->getTimestamp();
        $data = UpdateProjectLinkData::from(['choice' => ProjectLinkChoice::Confirm, 'codeExpiresAt' => $shown - 60]);

        $this->dispatch(new UpdateProjectLinkCommand($project->id, $data));

        $this->assertSame(ProjectLinkStatus::Reported, $this->linkOf($project)->status);
    }
}
