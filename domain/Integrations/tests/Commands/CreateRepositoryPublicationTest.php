<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Commands;

use App\Engine\Testing\Attributes\CommandTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Integrations\Commands\CreateRepositoryPublication\CreateRepositoryPublicationCommand;
use Domain\Integrations\Data\CreateRepositoryPublicationData;
use Domain\Integrations\Enums\RepositoryPublicationStatus;
use Domain\Integrations\Enums\RepositoryVisibility;
use Domain\Integrations\Exceptions\RepositoryPublicationRefused;
use Domain\Integrations\Jobs\PublishRepository;
use Domain\Integrations\Tests\Support\SeedsIntegrations;
use Domain\Projects\ProjectsApi;
use Illuminate\Support\Facades\Queue;

#[CommandTest(CreateRepositoryPublicationCommand::class)]
final class CreateRepositoryPublicationTest extends EngineTestCase
{
    use SeedsIntegrations;

    public function test_a_project_the_journal_keeps_is_to_be_published_and_its_work_is_queued(): void
    {
        $actor = $this->actor();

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

        $this->fakeGithubRepositories();

        $account = $this->connectedAccount($actor);
        $project = $this->publishableProject();

        $this->domain(ProjectsApi::class)->update($project->id, remote: 'https://github.com/octo-test/elsewhere.git');

        $this->expectExceptionObject(RepositoryPublicationRefused::notPublishable());

        $this->dispatch(new CreateRepositoryPublicationCommand($account->id, $project->id, $this->data()));
    }

    public function test_a_project_that_is_being_published_is_refused(): void
    {
        $actor = $this->actor();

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

    /**
     * A private repository named after the project.
     */
    private function data(): CreateRepositoryPublicationData
    {
        return CreateRepositoryPublicationData::from([
            'name' => 'garden-planner',
            'visibility' => RepositoryVisibility::Private,
        ]);
    }
}
