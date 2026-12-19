<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Commands;

use App\Engine\Testing\Attributes\CommandTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Integrations\Commands\CreateRepositoryPublication\CreateRepositoryPublicationCommand;
use Domain\Integrations\Commands\StartPushAttempt\StartPushAttemptCommand;
use Domain\Integrations\Commands\UpdateRepositoryPublication\UpdateRepositoryPublicationCommand;
use Domain\Integrations\Data\CreateRepositoryPublicationData;
use Domain\Integrations\Data\StartPushAttemptData;
use Domain\Integrations\Data\UpdateRepositoryPublicationData;
use Domain\Integrations\Enums\RepositoryVisibility;
use Domain\Integrations\Exceptions\RepositoryPublicationRefused;
use Domain\Integrations\Jobs\PublishRepository;
use Domain\Integrations\Models\RepositoryPublication;
use Domain\Integrations\Tests\Support\SeedsIntegrations;
use Illuminate\Support\Facades\Queue;

#[CommandTest(StartPushAttemptCommand::class)]
final class StartPushAttemptTest extends EngineTestCase
{
    use SeedsIntegrations;

    /**
     * The digest.
     */
    private const string DIGEST = 'a1b2c3';

    public function test_each_push_is_a_new_attempt_with_its_own_token_and_container(): void
    {
        $publicationId = $this->pushing();
        $data = StartPushAttemptData::new(self::DIGEST);

        $this->dispatch(new StartPushAttemptCommand($publicationId, $data));

        $publication = RepositoryPublication::query()->findOrFail($publicationId);

        $this->assertSame(1, $publication->attempt);
        $this->assertSame(self::DIGEST, $publication->token_digest->get());
        $this->assertStringEndsWith('-1', $publication->containerName());
    }

    public function test_a_publication_that_ended_starts_no_push(): void
    {
        $publicationId = $this->pushing();

        $this->dispatch(
            new UpdateRepositoryPublicationCommand($publicationId, UpdateRepositoryPublicationData::published()),
        );

        $this->expectExceptionObject(RepositoryPublicationRefused::ended());

        $this->dispatch(new StartPushAttemptCommand($publicationId, StartPushAttemptData::new(self::DIGEST)));
    }

    /**
     * A publication whose repository is made; gives its id.
     */
    private function pushing(): string
    {
        $actor = $this->actor();

        $this->fakeSecrets();
        $this->fakeGithubRepositories();

        $account = $this->connectedAccount($actor);
        $project = $this->publishableProject();

        $data = CreateRepositoryPublicationData::new('garden-planner', RepositoryVisibility::Public);

        Queue::fake([PublishRepository::class]);

        $publication = $this->dispatch(new CreateRepositoryPublicationCommand($account->id, $project->id, $data));

        $this->dispatch(
            new UpdateRepositoryPublicationCommand(
                $publication->id,
                UpdateRepositoryPublicationData::made('octo-test/garden-planner'),
            ),
        );

        return $publication->id;
    }
}
