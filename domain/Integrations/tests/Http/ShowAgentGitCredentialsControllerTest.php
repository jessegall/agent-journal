<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Http;

use App\Drivers\Claude\StreamJsonDriver;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Options\None;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Commands\RemoveInboxMember\RemoveInboxMemberCommand;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\InboxFilters;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Domain\Integrations\Commands\DeleteIntegrationAccount\DeleteIntegrationAccountCommand;
use Domain\Integrations\Http\Controllers\ShowAgentGitCredentialsController;
use Domain\Integrations\Tests\Support\SeedsIntegrations;
use Illuminate\Support\Facades\Bus;
use Illuminate\Testing\TestResponse;

#[Tests(ShowAgentGitCredentialsController::class)]
final class ShowAgentGitCredentialsControllerTest extends EngineTestCase
{
    use SeedsAccounts;
    use SeedsInbox;
    use SeedsIntegrations;

    /**
     * The token.
     */
    private const string TOKEN = 'a-run-token-of-forty-characters-for-the-test';

    private string $accountId = '';

    public function test_an_agent_that_shares_a_chat_with_the_owner_gets_the_login_of_the_connected_account(): void
    {
        $agent = $this->agentOfConnectedOwner();

        $this->loginResponseFor($agent, 'github.com')
            ->assertOk()
            ->assertSeeText('username=x-access-token')
            ->assertSeeText('password=fake-token-for-tests')
            ->assertHeader('Cache-Control', 'no-store, private');
    }

    public function test_an_account_whose_service_was_removed_gives_no_login(): void
    {
        $this->withExceptionHandling();

        $agent = $this->agentOfConnectedOwner();

        $this->removeServices();

        $this->loginResponseFor($agent, 'github.com')->assertNotFound();
    }

    public function test_an_agent_that_shares_no_chat_with_the_owner_gets_nothing(): void
    {
        $this->withExceptionHandling();

        $this->agentOfConnectedOwner();

        $stranger = $this->agentActor();

        $this->startRun($stranger);

        $this->loginResponseFor($stranger, 'github.com')->assertNotFound();
    }

    public function test_an_agent_that_was_removed_from_the_chat_gets_nothing(): void
    {
        $this->withExceptionHandling();

        $agent = $this->agentOfConnectedOwner();
        $chat = $this->domain(InboxesApi::class)->findMany(InboxFilters::forActor($agent))->sole();

        $this->dispatch(new RemoveInboxMemberCommand($chat->id, $agent->actorId()));

        $this->loginResponseFor($agent, 'github.com')->assertNotFound();
    }

    public function test_another_host_gets_nothing(): void
    {
        $this->withExceptionHandling();

        $agent = $this->agentOfConnectedOwner();

        $this->loginResponseFor($agent, 'gitlab.com')->assertNotFound();
    }

    public function test_without_a_connected_account_there_is_no_login(): void
    {
        $this->withExceptionHandling();

        $owner = $this->actor();
        $agent = $this->agentActor();

        $this->inboxWith($owner, $agent);
        $this->startRun($agent);

        $this->loginResponseFor($agent, 'github.com')->assertNotFound();
    }

    public function test_the_login_stops_once_the_account_is_disconnected(): void
    {
        $this->withExceptionHandling();

        $agent = $this->agentOfConnectedOwner();

        $this->loginResponseFor($agent, 'github.com')->assertOk();

        $this->dispatch(new DeleteIntegrationAccountCommand($this->accountId));

        $this->loginResponseFor($agent, 'github.com')->assertNotFound();
    }

    public function test_a_request_without_the_token_of_an_open_run_is_refused(): void
    {
        $this->withExceptionHandling();

        $this->agentOfConnectedOwner();

        $this->call('POST', route('integrations.git.credentials'), [], [], [], [
            'HTTP_AUTHORIZATION' => 'Bearer another-token',
            'CONTENT_TYPE' => 'text/plain',
        ], "protocol=https\nhost=github.com\n")->assertUnauthorized();
    }

    /**
     * An agent in a chat with a user whose GitHub account is connected.
     */
    private function agentOfConnectedOwner(): Actor
    {
        Bus::fake();
        $this->fakeSecrets();
        $this->fakeGithub();

        $owner = $this->actor();
        $agent = $this->agentActor();

        $this->accountId = $this->connectedAccount($owner)->id;

        $this->inboxWith($owner, $agent);

        $this->startRun($agent);

        return $agent;
    }

    /**
     * Opens a run of the agent whose token is its own.
     */
    private function startRun(Actor $agent): void
    {
        $tokenHash = DriverRun::hashOf($this->tokenOf($agent));

        $this->dispatch(
            new CreateDriverRunCommand(
                $agent->actorId(),
                'none',
                $tokenHash,
                driver: StreamJsonDriver::class,
                workingFolder: None::create(),
            ),
        );
    }

    /**
     * What Git's credential helper gets when it asks the journal for the host's login as the agent's run.
     */
    private function loginResponseFor(Actor $agent, string $host): TestResponse
    {
        return $this->call('POST', route('integrations.git.credentials'), [], [], [], [
            'HTTP_AUTHORIZATION' => 'Bearer '.$this->tokenOf($agent),
            'CONTENT_TYPE' => 'text/plain',
        ], "protocol=https\nhost={$host}\n");
    }

    /**
     * The token of the agent's run.
     */
    private function tokenOf(Actor $agent): string
    {
        return self::TOKEN.$agent->actorId();
    }
}
