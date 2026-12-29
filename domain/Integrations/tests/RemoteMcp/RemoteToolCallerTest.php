<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\RemoteMcp;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Options\Some;
use App\Mcp\JournalServer;
use Domain\Integrations\Commands\ClaimSignInRenewal\ClaimSignInRenewalCommand;
use Domain\Integrations\Commands\CreateDescribedService\CreateDescribedServiceCommand;
use Domain\Integrations\Data\ActionChoiceData;
use Domain\Integrations\Data\OAuthGrantData;
use Domain\Integrations\Data\SavedSignInData;
use Domain\Integrations\Data\ServiceDraftData;
use Domain\Integrations\Data\ServiceReadingData;
use Domain\Integrations\Exceptions\ActionRefused;
use Domain\Integrations\Mcp\Tools\CallIntegrationActionTool;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\RemoteMcp\RemoteToolCaller;
use Domain\Integrations\Support\ServiceReader;
use Domain\Integrations\Tests\Support\OffersActions;
use Domain\Integrations\Tests\Support\PlaysRemoteServer;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Laravel\Mcp\Client\OAuth\Enums\TokenEndpointAuthMethod;
use Laravel\Mcp\Server\Testing\TestResponse;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(RemoteToolCaller::class)]
final class RemoteToolCallerTest extends EngineTestCase
{
    use OffersActions;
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

    public function test_a_call_while_another_renews_is_refused_at_once_until_the_renewal_is_given_up(): void
    {
        [$agent, $account] = $this->reader();

        $reference = $account->secret_reference->get();

        $this->travel(2)->hours();
        $this->dispatch(new ClaimSignInRenewalCommand($account->id, $reference));

        $this->forecastFor($agent, $account)->assertHasErrors([ActionRefused::renewing()->getMessage()]);

        $this->assertSame(0, $this->renewalsSent());

        $this->travel(31)->seconds();

        $this->forecastFor($agent, $account)->assertHasNoErrors();

        $this->assertSame(1, $this->renewalsSent());
    }

    public function test_a_failed_renewal_is_free_for_the_next_call(): void
    {
        [$agent, $account] = $this->reader();

        $this->travel(2)->hours();

        $this->refreshConnectionFails = true;

        $this->forecastFor($agent, $account)->assertHasErrors([ActionRefused::unreachable()->getMessage()]);

        $this->refreshConnectionFails = false;

        $this->forecastFor($agent, $account)->assertHasNoErrors();
    }

    public function test_a_token_the_server_turns_down_before_it_ends_is_renewed_once_and_the_call_goes_through(): void
    {
        [$agent, $account] = $this->reader();

        $this->turnedDownTokens = [self::FIRST_TOKEN];

        $this->forecastFor($agent, $account)->assertHasNoErrors();

        $renewals = Http::recorded(static fn (Request $request): bool => str_ends_with($request->url(), '/token'));

        $this->assertCount(1, $renewals);
    }

    public function test_a_temporarily_unavailable_token_endpoint_does_not_mark_the_sign_in_refused(): void
    {
        [$agent, $account] = $this->reader();

        $this->travel(2)->hours();

        $this->refreshStatus = 503;

        $this->forecastFor($agent, $account)
            ->assertHasErrors([ActionRefused::unreachable()->getMessage()]);

        $this->assertTrue($account->fresh()->sign_in_refused_at->isEmpty());
    }

    public function test_an_auth_server_discovery_failure_does_not_mark_the_sign_in_refused(): void
    {
        [$agent, $account] = $this->reader();

        $this->travel(2)->hours();

        $this->discoveryStatus = 401;

        $this->forecastFor($agent, $account)
            ->assertHasErrors([ActionRefused::unreachable()->getMessage()]);

        $this->assertTrue($account->fresh()->sign_in_refused_at->isEmpty());
    }

    public function test_an_unreachable_token_endpoint_does_not_mark_the_sign_in_refused(): void
    {
        [$agent, $account] = $this->reader();

        $this->travel(2)->hours();

        $this->refreshConnectionFails = true;

        $this->forecastFor($agent, $account)
            ->assertHasErrors([ActionRefused::unreachable()->getMessage()]);

        $this->assertTrue($account->fresh()->sign_in_refused_at->isEmpty());
    }

    public function test_a_refused_refresh_token_marks_the_sign_in_refused(): void
    {
        [$agent, $account] = $this->reader();

        $this->travel(2)->hours();

        $this->refreshStatus = 400;

        $this->forecastFor($agent, $account)
            ->assertHasErrors([ActionRefused::signedOut()->getMessage()]);

        $this->assertTrue($account->fresh()->sign_in_refused_at->isDefined());
    }

    public function test_an_unauthorized_refresh_token_marks_the_sign_in_refused(): void
    {
        [$agent, $account] = $this->reader();

        $this->travel(2)->hours();

        $this->refreshStatus = 401;

        $this->forecastFor($agent, $account)
            ->assertHasErrors([ActionRefused::signedOut()->getMessage()]);

        $this->assertTrue($account->fresh()->sign_in_refused_at->isDefined());
    }

    public function test_a_service_saved_without_a_sign_in_says_it_wants_one(): void
    {
        $this->fakeSecrets();

        $this->playServer(openSignIn: new Some([]));

        $reading = $this->app->make(ServiceReader::class)->readServer(self::SERVER_URL);

        [$agent, $account] = $this->readerOf($this->draftOf($reading));

        $this->forecastFor($agent, $account)->assertHasErrors([__('integrations.action_refused.sign_in_missing')]);
    }

    /**
     * How often a refresh token was sent to the server.
     */
    private function renewalsSent(): int
    {
        return Http::recorded(static fn (Request $request): bool => str_ends_with($request->url(), '/token'))->count();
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
        $draft = $this->draftOf($reading)->withSignIn($reading->signIns[0]->key, $signIn);

        return $this->readerOf($draft);
    }

    /**
     * The draft of a new service with what was read.
     */
    private function draftOf(ServiceReadingData $reading): ServiceDraftData
    {
        $id = Str::lower((string) Str::ulid());

        return ServiceDraftData::from([
            'id' => $id,
            'reading' => $reading,
            'accountId' => $id,
        ]);
    }

    /**
     * An agent that reads the forecast of the service, saved from its draft.
     *
     * @param  ServiceDraftData  $draft
     * @return array{Actor, IntegrationAccount}
     */
    private function readerOf(ServiceDraftData $draft): array
    {
        $data = $draft->toService('Weather tools', ActionChoiceData::from(['isAll' => true]));

        $this->asActor($this->newActor(), fn () => $this->dispatch(new CreateDescribedServiceCommand($data)));

        $account = IntegrationAccount::query()->findOrFail($draft->accountId);
        $agent = $this->newActor();

        $this->offer($agent, reads: [$this->nameOf($account, 'forecast')]);

        $this->workForOwnerOf($account, $agent);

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
