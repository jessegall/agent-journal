<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Http;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Integrations\Commands\CreateRepositoryPublication\CreateRepositoryPublicationCommand;
use Domain\Integrations\Commands\StartPushAttempt\StartPushAttemptCommand;
use Domain\Integrations\Commands\UpdateRepositoryPublication\UpdateRepositoryPublicationCommand;
use Domain\Integrations\Data\CreateRepositoryPublicationData;
use Domain\Integrations\Data\StartPushAttemptData;
use Domain\Integrations\Data\UpdateRepositoryPublicationData;
use Domain\Integrations\Enums\RepositoryVisibility;
use Domain\Integrations\Http\Controllers\ShowPushCredentialsController;
use Domain\Integrations\Jobs\PublishRepository;
use Domain\Integrations\Tests\Support\SeedsIntegrations;
use Illuminate\Support\Facades\Queue;
use Illuminate\Testing\TestResponse;

#[Tests(ShowPushCredentialsController::class)]
final class ShowPushCredentialsControllerTest extends EngineTestCase
{
    use SeedsIntegrations;

    /**
     * The push token.
     */
    private const string PUSH_TOKEN = 'a-one-time-push-token-for-the-test';

    /**
     * The made repository.
     */
    private const string MADE_REPOSITORY = 'octo-test/garden-planner';

    public function test_the_push_s_token_gets_the_login_of_its_new_repository(): void
    {
        $this->pushingPublication();

        $this->loginResponseFor(self::PUSH_TOKEN, self::MADE_REPOSITORY)
            ->assertOk()
            ->assertSeeText('username=x-access-token')
            ->assertSeeText('password=fake-token-for-tests')
            ->assertHeader('Cache-Control', 'no-store, private');
    }

    public function test_another_repository_another_token_or_an_ended_publication_gets_nothing(): void
    {
        $this->withExceptionHandling();

        $publicationId = $this->pushingPublication();

        $this->loginResponseFor(self::PUSH_TOKEN, 'someone/else')->assertNotFound();
        $this->loginResponseFor('another-token', self::MADE_REPOSITORY)->assertNotFound();

        $this->dispatch(
            new UpdateRepositoryPublicationCommand($publicationId, UpdateRepositoryPublicationData::published()),
        );

        $this->loginResponseFor(self::PUSH_TOKEN, self::MADE_REPOSITORY)->assertNotFound();
    }

    /**
     * A publication whose repository is made and whose push asks with the test's token; gives its id.
     */
    private function pushingPublication(): string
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
                UpdateRepositoryPublicationData::made(self::MADE_REPOSITORY),
            ),
        );

        $this->dispatch(
            new StartPushAttemptCommand($publication->id, StartPushAttemptData::new(hash('sha256', self::PUSH_TOKEN))),
        );

        return $publication->id;
    }

    /**
     * What the journal answers Git's request for a login of the repository with the token.
     */
    private function loginResponseFor(string $token, string $repository): TestResponse
    {
        $request = "protocol=https\nhost=github.com\npath={$repository}.git\n";

        return $this->call('POST', route('integrations.publications.credentials'), [], [], [], [
            'HTTP_AUTHORIZATION' => "Bearer {$token}",
            'CONTENT_TYPE' => 'text/plain',
        ], $request);
    }
}
