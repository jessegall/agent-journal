<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\RemoteMcp;

use App\Engine\Actors\Contracts\Actor;
use App\Mcp\JournalServer;
use Domain\Integrations\Commands\CreateDescribedAccount\CreateDescribedAccountCommand;
use Domain\Integrations\Data\ActionChoiceData;
use Domain\Integrations\Data\OAuthGrantData;
use Domain\Integrations\Data\SavedSignInData;
use Domain\Integrations\Data\ServiceDraftData;
use Domain\Integrations\Exceptions\ActionRefused;
use Domain\Integrations\Mcp\Tools\CallIntegrationActionTool;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\RemoteMcp\RemoteToolCaller;
use Domain\Integrations\Support\ServiceReader;
use Domain\Integrations\Tests\Support\PlaysRemoteServer;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Laravel\Mcp\Client\OAuth\Enums\TokenEndpointAuthMethod;
use Laravel\Mcp\Server\Testing\TestResponse;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;

#[Tests(RemoteToolCaller::class)]
final class RemoteToolCallerTest extends EngineTestCase
{
    use PlaysRemoteServer;

    public function test_an_agent_calls_a_tool_of_the_server_with_the_saved_token(): void
    {
        [$agent, $account] = $this->reader();

        $this->forecastFor($agent, $account)->assertHasNoErrors()->assertSee('Gent');
    }

    public function test_a_tool_that_changed_since_its_review_is_not_called(): void
    {
        [$agent, $account] = $this->reader();

        $this->tools[0]['inputSchema']['properties']['address'] = ['type' => 'string'];

        $this->forecastFor($agent, $account)->assertHasErrors([ActionRefused::unavailable()->getMessage()]);

        Http::assertNotSent(static fn (Request $request): bool => ($request->data()['method'] ?? '') === 'tools/call');
    }

    public function test_a_token_that_ended_is_renewed_once_before_the_call(): void
    {
        [$agent, $account] = $this->reader();

        $before = $account->secret_reference->get();

        $this->travel(2)->hours();

        $this->forecastFor($agent, $account)->assertHasNoErrors();
        $this->forecastFor($agent, $account)->assertHasNoErrors();

        $this->assertNotSame($before, $account->fresh()->secret_reference->get());

        $renewals = Http::recorded(static fn (Request $request): bool => str_ends_with($request->url(), '/token'));

        $this->assertCount(1, $renewals);
    }

    public function test_a_token_the_server_turns_down_before_it_ends_is_renewed_once_and_the_call_goes_through(): void
    {
        [$agent, $account] = $this->reader();

        $this->turnedDownTokens = [self::FIRST_TOKEN];

        $this->forecastFor($agent, $account)->assertHasNoErrors();

        $renewals = Http::recorded(static fn (Request $request): bool => str_ends_with($request->url(), '/token'));

        $this->assertCount(1, $renewals);
    }

    /**
     * An agent that reads the forecast of a server signed in to with a token that ends in an hour.
     *
     * @return array{Actor, IntegrationAccount}
     */
    private function reader(): array
    {
        $this->fakeSecrets();

        $this->playServer(wantsSignIn: true);

        $grant = OAuthGrantData::from([
            'clientId' => 'journal-of-the-tests',
            'authMethod' => TokenEndpointAuthMethod::None,
            'refreshToken' => 'fake-refresh-token-for-tests',
            'expiresAt' => now()->addHour()->getTimestamp(),
        ]);

        $signIn = SavedSignInData::from([
            'values' => ['token' => self::FIRST_TOKEN],
            'grant' => $grant,
        ]);

        $reading = $this->app->make(ServiceReader::class)->readServerWith(self::SERVER_URL, $signIn);
        $id = Str::lower((string) Str::ulid());

        $draft = ServiceDraftData::from([
            'id' => $id,
            'reading' => $reading,
            'accountId' => $id,
        ])->withSignIn($reading->signIns[0]->key, $signIn);

        $service = $draft->toService('Weather tools', ActionChoiceData::from(['isAll' => true]));

        $this->asActor($this->newActor(), fn () => $this->dispatch(new CreateDescribedAccountCommand($service)));

        $account = IntegrationAccount::query()->findOrFail($id);
        $agent = $this->newActor();

        $this->offer($agent, reads: [$this->nameOf($account, 'forecast')]);

        return [$agent, $account];
    }

    /**
     * What the agent is told when it reads the forecast of Gent.
     */
    private function forecastFor(Actor $agent, IntegrationAccount $account): TestResponse
    {
        $arguments = [
            'action' => $this->nameOf($account, 'forecast'),
            'arguments' => ['city' => 'Gent'],
        ];

        return $this->asActor(
            $agent,
            static fn (): TestResponse => JournalServer::tool(CallIntegrationActionTool::class, $arguments),
        );
    }
}
