<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Commands;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Projects\Commands\ConfirmProjectLink\ConfirmProjectLinkCommand;
use Domain\Projects\Enums\LinkedClient;
use Domain\Projects\Exceptions\ProjectRefused;
use Domain\Projects\ProjectsApi;
use Domain\Projects\Tests\Support\SeedsLinks;

#[Tests(ConfirmProjectLinkCommand::class)]
final class ConfirmProjectLinkTest extends EngineTestCase
{
    use SeedsLinks;

    public function test_a_confirmed_folder_is_linked_with_a_new_key(): void
    {
        [$project, $code] = $this->waitingProject($this->actor());

        $this->sendReport($project, $code);

        $this->dispatch(new ConfirmProjectLinkCommand($project->id));

        $link = $this->linkOf($project);
        $found = $this->domain(ProjectsApi::class)->findByLinkKey($link->key()->get());

        $this->assertSame('/Users/someone/journal', $link->folder->get());
        $this->assertSame('git@example.com:someone/journal.git', $link->remote->get());
        $this->assertSame($project->id, $found->get()->id);
        $this->assertTrue($link->client->is(LinkedClient::Installed));
    }

    public function test_a_project_made_without_a_folder_takes_the_folder_and_name_of_its_first_link(): void
    {
        [$project, $code] = $this->waitingProject($this->actor(), '');

        $this->sendReport($project, $code, '/Users/someone/site');

        $this->dispatch(new ConfirmProjectLinkCommand($project->id));

        $linked = $project->fresh();

        $this->assertSame(['site', '/Users/someone/site'], [$linked->name, $linked->folderLocation()->get()]);
    }

    public function test_a_new_folder_replaces_the_key_of_the_old_one_only_once_confirmed(): void
    {
        $actor = $this->actor();
        [$project, $code] = $this->waitingProject($actor);
        $projects = $this->domain(ProjectsApi::class);

        $this->sendReport($project, $code);

        $this->dispatch(new ConfirmProjectLinkCommand($project->id));

        $oldKey = $this->linkOf($project)->key()->get();

        $this->asActor($actor, fn () => $projects->createLink($project->id));

        $this->assertSame($project->id, $projects->findByLinkKey($oldKey)->get()->id);

        $this->travel(2)->seconds();
        $this->sendReport($project, $this->linkOf($project)->oneTimeCode()->get(), '/Users/someone/moved');
        $this->dispatch(new ConfirmProjectLinkCommand($project->id));

        $newKey = $this->linkOf($project)->key()->get();

        $this->assertNotSame($oldKey, $newKey);
        $this->assertTrue($projects->findByLinkKey($oldKey)->isEmpty());
    }

    public function test_a_link_without_a_report_is_refused(): void
    {
        [$project] = $this->waitingProject($this->actor());

        $this->expectExceptionObject(ProjectRefused::nothingReported());

        $this->dispatch(new ConfirmProjectLinkCommand($project->id));
    }
}
