<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Commands;

use Domain\Integrations\Commands\CreateRepositoryImport\CreateRepositoryImportCommand;
use Domain\Integrations\Data\CreateRepositoryImportData;
use Domain\Integrations\Events\RepositoryImportCreated;
use Domain\Integrations\Exceptions\IntegrationAccountRefused;
use Domain\Integrations\Jobs\CheckRepositoryImport;
use Domain\Integrations\Tests\Support\SeedsIntegrations;
use Domain\Projects\Contracts\ProjectsApi;
use Domain\Projects\Jobs\PrepareProjectVolume;
use Domain\Projects\Models\Project;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Validation\ValidationException;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(CreateRepositoryImportCommand::class)]
final class CreateRepositoryImportTest extends EngineTestCase
{
    use SeedsIntegrations;

    public function test_a_confirmed_preview_makes_the_import_the_project_and_its_volume_at_once(): void
    {
        Bus::fake();
        $this->fakeSecrets();
        $this->fakeGithub();

        $this->agentsDisk();

        $this->recordEvents();

        $actor = $this->actor();
        $account = $this->connectedAccount($actor);

        $import = $this->imported($account->id, $this->importData());
        $project = $this->domain(ProjectsApi::class)->findOrFailById($import->projectId->get());

        $this->assertSame(self::READABLE_COMMIT, $import->commit->get());
        $this->assertSame('hello', $project->name);
        $this->assertSame(1, Project::query()->findOrFail($project->id)->countVolumeStorages());
        $this->assertFalse(Project::query()->findOrFail($project->id)->hasLink());
        $this->assertSame('https://github.com/'.self::READABLE_REPOSITORY.'.git', $project->remote->get());
        $this->assertSame(self::READABLE_BRANCH, $project->branch->get());

        $this->assertDatabaseHas('project_github_accounts', [
            'project_id' => $project->id,
            'account_id' => $account->id,
            'repository' => self::READABLE_REPOSITORY,
        ]);

        $this->get("/projects/{$project->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->where('sections.state.label', __('projects.page.import.state.coming')));

        $this->assertRaised(
            RepositoryImportCreated::class,
            fn (RepositoryImportCreated $event) => $event->importId === $import->id,
        );

        Bus::assertDispatched(PrepareProjectVolume::class);
    }

    public function test_the_same_preview_confirmed_twice_gives_the_same_import_and_project(): void
    {
        Bus::fake();
        $this->fakeSecrets();
        $this->fakeGithub();

        $this->agentsDisk();

        $account = $this->connectedAccount($this->actor());

        $first = $this->imported($account->id, $this->importData());
        $second = $this->imported($account->id, $this->importData());

        $this->assertSame($first->id, $second->id);
        $this->assertDatabaseCount('repository_imports', 1);
        $this->assertCount(1, Project::query()->newestNumberFirst()->listable()->get());
    }

    public function test_a_chosen_branch_is_the_one_the_import_clones(): void
    {
        Bus::fake();
        $this->fakeSecrets();
        $this->fakeGithub();

        $this->agentsDisk();

        $account = $this->connectedAccount($this->actor());
        $data = CreateRepositoryImportData::new(self::READABLE_REPOSITORY, branch: self::SECOND_BRANCH);

        $import = $this->imported($account->id, $data);

        $this->assertDatabaseHas('repository_imports', [
            'id' => $import->id,
            'branch' => self::SECOND_BRANCH,
            'commit' => self::SECOND_COMMIT,
        ]);
    }

    public function test_two_branches_at_the_same_commit_are_two_imports(): void
    {
        Bus::fake();
        $this->fakeSecrets();
        $this->fakeGithub();

        $this->agentsDisk();

        $account = $this->connectedAccount($this->actor());
        $sameCommitData = $this->importData(self::SAME_COMMIT_BRANCH);

        $first = $this->imported($account->id, $this->importData());
        $second = $this->imported($account->id, $sameCommitData);

        $this->assertSame($first->commit->get(), $second->commit->get());
        $this->assertNotSame($first->projectId->get(), $second->projectId->get());

        $this->assertDatabaseHas('repository_imports', [
            'id' => $second->id,
            'branch' => self::SAME_COMMIT_BRANCH,
        ]);
    }

    public function test_an_empty_repository_is_imported_without_a_commit(): void
    {
        Bus::fake();
        $this->fakeSecrets();
        $this->fakeEmptyRepository();

        $this->agentsDisk();

        $account = $this->connectedAccount($this->actor());
        $data = CreateRepositoryImportData::new(self::EMPTY_REPOSITORY);
        $import = $this->imported($account->id, $data);

        $this->assertTrue($import->commit->isEmpty());
        $this->assertSame(self::READABLE_BRANCH, $import->branch->get());
        $this->assertTrue($import->projectId->isDefined());
    }

    public function test_the_request_asks_github_nothing_and_saves_the_import_without_a_project(): void
    {
        $this->fakeSecrets();
        $this->fakeGithub();

        $account = $this->connectedAccount($this->actor());
        $asked = Http::recorded()->count();

        Queue::fake([CheckRepositoryImport::class]);

        $first = $this->dispatch(new CreateRepositoryImportCommand($account->id, $this->importData()));
        $second = $this->dispatch(new CreateRepositoryImportCommand($account->id, $this->importData()));

        Http::assertSentCount($asked);
        Queue::assertPushed(CheckRepositoryImport::class, 1);
        $this->assertSame($first->id, $second->id);
        $this->assertTrue($first->projectId->isEmpty());

        $this->assertDatabaseHas('repository_imports', [
            'id' => $first->id,
            'check_status' => 'checking',
        ]);
    }

    public function test_a_branch_that_is_gone_is_kept_as_why_the_import_got_no_project(): void
    {
        Bus::fake();
        $this->fakeSecrets();
        $this->fakeGithub();

        $account = $this->connectedAccount($this->actor());

        $import = $this->imported($account->id, $this->importData('gone'));

        $this->assertTrue($import->projectId->isEmpty());
        $this->assertDatabaseHas('repository_imports', [
            'id' => $import->id,
            'refusal' => 'branch_gone',
        ]);
    }

    public function test_a_repository_the_account_cannot_read_gets_no_project(): void
    {
        Bus::fake();
        $this->fakeSecrets();
        $this->fakeGithub();

        $account = $this->connectedAccount($this->actor());
        $data = CreateRepositoryImportData::new('someone/private', self::READABLE_COMMIT);

        $import = $this->imported($account->id, $data);

        $this->assertDatabaseHas('repository_imports', [
            'id' => $import->id,
            'refusal' => 'unreadable',
        ]);
        Bus::assertNotDispatched(PrepareProjectVolume::class);
    }

    public function test_a_repository_that_escapes_out_of_the_folder_is_refused(): void
    {
        Bus::fake();
        $this->fakeSecrets();
        $this->fakeGithub();

        $actor = $this->actor();
        $account = $this->connectedAccount($actor);

        $this->assertThrows(fn () => $this->dispatch(new CreateRepositoryImportCommand(
            $account->id,
            CreateRepositoryImportData::new('../..', self::READABLE_COMMIT),
        )), ValidationException::class);
    }

    public function test_an_account_still_waiting_for_its_token_is_refused(): void
    {
        Bus::fake();
        $this->fakeSecrets();

        $actor = $this->actor();
        $account = $this->waitingAccount($actor);
        $command = new CreateRepositoryImportCommand($account->id, $this->importData());

        $this->assertThrows(fn () => $this->dispatch($command), IntegrationAccountRefused::class);
    }
}
