<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Commands;

use App\Engine\Testing\Attributes\CommandTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Integrations\Commands\CreateRepositoryImport\CreateRepositoryImportCommand;
use Domain\Integrations\Data\CreateRepositoryImportData;
use Domain\Integrations\Enums\RepositoryImportStatus;
use Domain\Integrations\Events\RepositoryImportCreated;
use Domain\Integrations\Exceptions\IntegrationAccountRefused;
use Domain\Integrations\Exceptions\RepositoryImportRefused;
use Domain\Integrations\Jobs\CloneRepository;
use Domain\Integrations\Tests\Support\SeedsIntegrations;
use Domain\Projects\Contracts\ProjectsApi;
use Domain\Projects\Models\Project;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Bus;
use Illuminate\Validation\ValidationException;
use Inertia\Testing\AssertableInertia;

#[CommandTest(CreateRepositoryImportCommand::class)]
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

        $import = $this->dispatch(new CreateRepositoryImportCommand($account->id, $this->importData()));
        $project = $this->domain(ProjectsApi::class)->findOrFail($import->projectId->get());

        $this->assertSame(RepositoryImportStatus::Waiting, $import->status);
        $this->assertSame(self::READABLE_COMMIT, $import->commit);
        $this->assertSame('hello', $project->name);
        $this->assertSame(1, Project::query()->findOrFail($project->id)->countVolumeStorages());
        $this->assertFalse(Project::query()->findOrFail($project->id)->hasLink());
        $this->assertSame('https://github.com/'.self::READABLE_REPOSITORY.'.git', $project->remote->get());

        $this->get("/projects/{$project->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->where(
                'reader.fields',
                fn (Collection $fields): bool => $fields->contains(
                    'label',
                    __('integrations.reader_extension.cloning'),
                ),
            ));

        $this->assertRaised(
            RepositoryImportCreated::class,
            fn (RepositoryImportCreated $event) => $event->importId === $import->id,
        );

        Bus::assertDispatched(CloneRepository::class, fn (CloneRepository $job) => $job->importId === $import->id);
    }

    public function test_the_same_preview_confirmed_twice_gives_the_same_import_and_project(): void
    {
        Bus::fake();
        $this->fakeSecrets();
        $this->fakeGithub();

        $this->agentsDisk();

        $account = $this->connectedAccount($this->actor());

        $first = $this->dispatch(new CreateRepositoryImportCommand($account->id, $this->importData()));
        $second = $this->dispatch(new CreateRepositoryImportCommand($account->id, $this->importData()));

        $this->assertSame($first->id, $second->id);
        $this->assertDatabaseCount('repository_imports', 1);
        $this->assertCount(1, Project::query()->newestNumberFirst()->listable()->get());
    }

    public function test_a_repository_the_account_cannot_read_is_refused(): void
    {
        Bus::fake();
        $this->fakeSecrets();
        $this->fakeGithub();

        $actor = $this->actor();
        $account = $this->connectedAccount($actor);

        $command = new CreateRepositoryImportCommand(
            $account->id,
            CreateRepositoryImportData::new('someone/private', self::READABLE_BRANCH, self::READABLE_COMMIT),
        );

        $this->assertThrows(fn () => $this->dispatch($command), RepositoryImportRefused::class);
        $this->assertDatabaseCount('repository_imports', 0);
        Bus::assertNotDispatched(CloneRepository::class);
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
            CreateRepositoryImportData::new('../..', self::READABLE_BRANCH, self::READABLE_COMMIT),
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
