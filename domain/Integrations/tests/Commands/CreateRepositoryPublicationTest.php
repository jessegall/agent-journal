<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Commands;

use App\Engine\Options\Some;
use Domain\Integrations\Commands\CreateRepositoryPublication\CreateRepositoryPublicationCommand;
use Domain\Integrations\Data\CreateRepositoryPublicationData;
use Domain\Integrations\Enums\RepositoryPublicationStatus;
use Domain\Integrations\Enums\RepositoryVisibility;
use Domain\Integrations\Exceptions\RepositoryPublicationRefused;
use Domain\Integrations\Jobs\PublishRepository;
use Domain\Integrations\Models\RepositoryPublication;
use Domain\Integrations\Tests\Support\SeedsIntegrations;
use Domain\Projects\Contracts\ProjectsApi;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(CreateRepositoryPublicationCommand::class)]
final class CreateRepositoryPublicationTest extends EngineTestCase
{
    use SeedsIntegrations;

    public function test_a_project_the_journal_keeps_is_to_be_published_and_its_work_is_queued(): void
    {
        $actor = $this->actor();

        $this->fakeSecrets();
        $this->fakeGithubRepositories();

        $account = $this->connectedAccount($actor);
        $project = $this->publishableProject();

        Queue::fake([PublishRepository::class]);

        $publication = $this->dispatch(
            new CreateRepositoryPublicationCommand($account->id, $project->id, $this->data()),
        );

        $this->assertSame(RepositoryPublicationStatus::Creating, $publication->status);
        $this->assertSame(RepositoryVisibility::Private, $publication->visibility);

        Queue::assertPushed(
            PublishRepository::class,
            static fn (PublishRepository $job): bool => $job->publicationId === $publication->id,
        );
    }

    public function test_a_project_with_a_repository_already_is_refused(): void
    {
        $actor = $this->actor();

        $this->fakeSecrets();
        $this->fakeGithubRepositories();

        $account = $this->connectedAccount($actor);
        $project = $this->publishableProject();

        $this->domain(ProjectsApi::class)->changeRemote($project->id, 'https://github.com/octo-test/elsewhere.git');

        $this->expectExceptionObject(RepositoryPublicationRefused::notPublishable());

        $this->dispatch(new CreateRepositoryPublicationCommand($account->id, $project->id, $this->data()));
    }

    public function test_a_project_that_is_being_published_is_refused(): void
    {
        $actor = $this->actor();

        $this->fakeSecrets();
        $this->fakeGithubRepositories();

        $account = $this->connectedAccount($actor);
        $project = $this->publishableProject();

        Queue::fake([PublishRepository::class]);

        $command = new CreateRepositoryPublicationCommand($account->id, $project->id, $this->data());

        $this->dispatch($command);

        $this->assertThrows(
            fn () => $this->dispatch($command),
            RepositoryPublicationRefused::class,
        );

        Queue::assertPushedTimes(PublishRepository::class, 1);
    }

    public function test_a_group_at_a_service_without_groups_is_refused(): void
    {
        $actor = $this->actor();

        $this->fakeSecrets();
        $this->fakeGithubRepositories();

        $account = $this->connectedAccount($actor);
        $project = $this->publishableProject();
        $data = CreateRepositoryPublicationData::new('garden', RepositoryVisibility::Private, new Some('acme/web'));

        $this->expectExceptionObject(RepositoryPublicationRefused::withoutGroups());

        $this->dispatch(new CreateRepositoryPublicationCommand($account->id, $project->id, $data));
    }

    public function test_the_account_of_another_user_publishes_too(): void
    {
        $this->fakeSecrets();
        $this->fakeGithubRepositories();

        $account = $this->connectedAccount($this->actor());

        $this->actor();

        $project = $this->publishableProject();

        $this->dispatch(new CreateRepositoryPublicationCommand($account->id, $project->id, $this->data()));

        $this->assertSame($account->id, RepositoryPublication::query()->sole()->account_id);
    }

    /**
     * A private repository named after the project.
     */
    private function data(): CreateRepositoryPublicationData
    {
        return CreateRepositoryPublicationData::new('garden-planner', RepositoryVisibility::Private);
    }
}
