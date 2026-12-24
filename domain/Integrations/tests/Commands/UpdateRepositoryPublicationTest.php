<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Commands;

use Domain\Integrations\Commands\CreateRepositoryPublication\CreateRepositoryPublicationCommand;
use Domain\Integrations\Commands\UpdateRepositoryPublication\UpdateRepositoryPublicationCommand;
use Domain\Integrations\Data\CreateRepositoryPublicationData;
use Domain\Integrations\Data\UpdateRepositoryPublicationData;
use Domain\Integrations\Enums\RepositoryPublicationStatus;
use Domain\Integrations\Enums\RepositoryVisibility;
use Domain\Integrations\Exceptions\RepositoryPublicationRefused;
use Domain\Integrations\Jobs\PublishRepository;
use Domain\Integrations\Models\RepositoryPublication;
use Domain\Integrations\Tests\Support\SeedsIntegrations;
use Domain\Projects\Models\Project;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(UpdateRepositoryPublicationCommand::class)]
final class UpdateRepositoryPublicationTest extends EngineTestCase
{
    use SeedsIntegrations;

    public function test_a_made_repository_becomes_the_project_s_remote(): void
    {
        [$projectId, $publicationId] = $this->creating();

        $updated = $this->dispatch(
            new UpdateRepositoryPublicationCommand(
                $publicationId,
                UpdateRepositoryPublicationData::made('octo-test/garden-planner'),
            ),
        );

        $remote = Project::query()->findOrFail($projectId)->remoteAddress();

        $this->assertSame(RepositoryPublicationStatus::Pushing, $updated->status);
        $this->assertSame('https://github.com/octo-test/garden-planner.git', $remote->get());

        $this->assertDatabaseHas('project_github_accounts', [
            'project_id' => $projectId,
            'account_id' => RepositoryPublication::query()->findOrFail($publicationId)->account_id,
            'repository' => 'octo-test/garden-planner',
        ]);
    }

    public function test_a_publication_that_ended_is_not_changed_again(): void
    {
        [, $publicationId] = $this->creating();

        $this->dispatch(
            new UpdateRepositoryPublicationCommand($publicationId, UpdateRepositoryPublicationData::failed('Stopped.')),
        );

        $this->expectExceptionObject(RepositoryPublicationRefused::ended());

        $this->dispatch(
            new UpdateRepositoryPublicationCommand($publicationId, UpdateRepositoryPublicationData::published()),
        );
    }

    /**
     * A new publication of a publishable project; gives the project's and the publication's ids.
     *
     * @return array{string, string}
     */
    private function creating(): array
    {
        $actor = $this->actor();

        $this->fakeSecrets();
        $this->fakeGithubRepositories();

        $account = $this->connectedAccount($actor);
        $project = $this->publishableProject();

        $data = CreateRepositoryPublicationData::new('garden-planner', RepositoryVisibility::Public);

        Queue::fake([PublishRepository::class]);

        $publication = $this->dispatch(new CreateRepositoryPublicationCommand($account->id, $project->id, $data));

        return [$project->id, $publication->id];
    }
}
