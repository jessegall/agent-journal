<?php

declare(strict_types=1);

namespace Domain\Secrets\Tests\Routes;

use App\Drivers\Claude\StreamJsonDriver;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Options\None;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Models\DriverRun;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Secrets\Http\Controllers\OpenSecretController;
use Domain\Secrets\Tests\Support\SeedsSecrets;
use Illuminate\Support\Facades\Auth;
use Illuminate\Testing\TestResponse;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;

#[Tests(OpenSecretController::class)]
final class OpenSecretControllerTest extends EngineTestCase
{
    use SeedsAccounts;
    use SeedsSecrets;

    private const string TOKEN = 'a-token-of-forty-characters-for-the-test';

    private const string VALUE = 'made-up-value';

    public function test_an_agent_gets_the_value_once_the_owner_put_the_token_in_its_chat(): void
    {
        $this->fakeSecrets();
        $this->withExceptionHandling();

        $user = $this->actor();
        $agent = $this->runningAgent();
        $secret = $this->savedSecret(self::VALUE);
        $token = $secret->asResource()->token();
        $inboxes = $this->domain(InboxesApi::class);
        $inbox = $inboxes->create(label: 'Talk', members: [$user, $agent]);

        $this->open($secret->id)->assertNotFound();

        $this->asActor($agent, fn () => $inboxes->send($inbox->id, "I want {$token}."));

        $this->open($secret->id)->assertNotFound();

        $this->asActor($user, fn () => $inboxes->send($inbox->id, "Use {$token} for it."));

        $response = $this->open($secret->id)->assertOk();

        $this->assertSame(self::VALUE, $response->content());
        $this->assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));
    }

    public function test_a_token_in_a_chat_without_the_agent_gives_nothing(): void
    {
        $this->fakeSecrets();
        $this->withExceptionHandling();

        $user = $this->actor();

        $this->runningAgent();

        $secret = $this->savedSecret(self::VALUE);
        $inboxes = $this->domain(InboxesApi::class);
        $inbox = $inboxes->create(label: 'Alone', members: [$user]);

        $inboxes->send($inbox->id, $secret->asResource()->token());

        $this->open($secret->id)->assertNotFound();
    }

    /**
     * An agent with a run the token opens.
     */
    private function runningAgent(): Actor
    {
        $agent = $this->agentActor();

        $this->dispatch(new CreateDriverRunCommand(
            $agent->actorId(),
            '01JAAAAAAAAAAAAAAAAAAAAAAA',
            DriverRun::hashOf(self::TOKEN),
            driver: StreamJsonDriver::class,
            workingFolder: None::create(),
        ));

        return $agent;
    }

    /**
     * Asks for the value as the program that runs the agent's command does, which no user is signed in to.
     */
    private function open(string $secretId): TestResponse
    {
        Auth::logout();

        return $this->post("/secret-values/{$secretId}", headers: ['Authorization' => 'Bearer '.self::TOKEN]);
    }
}
