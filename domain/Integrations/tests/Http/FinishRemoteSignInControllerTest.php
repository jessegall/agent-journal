<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Http;

use App\Engine\Options\Some;
use Domain\Integrations\Data\ActionChoiceData;
use Domain\Integrations\Data\ServiceDraftData;
use Domain\Integrations\Http\Controllers\FinishRemoteSignInController;
use Domain\Integrations\Support\ServiceDraftCache;
use Domain\Integrations\Support\ServiceReader;
use Domain\Integrations\Tests\Support\PlaysRemoteServer;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;

#[Tests(FinishRemoteSignInController::class)]
final class FinishRemoteSignInControllerTest extends EngineTestCase
{
    use PlaysRemoteServer;

    public function test_the_browser_signs_in_on_the_servers_page_and_comes_back_to_the_review(): void
    {
        [$drafts, $draft, $query] = $this->leave();

        $this->assertSame('S256', $query['code_challenge_method']);
        $this->assertSame(route('integrations.remote-sign-in.return'), $query['redirect_uri']);

        $this->get(route('integrations.remote-sign-in.return', [
            'code' => 'a-code',
            'state' => $query['state'],
        ]))->assertRedirect(route('integrations.index'));

        $signedIn = $drafts->get($draft->id);

        $this->assertSame(self::FIRST_TOKEN, $signedIn->signIn->get()->values['token']);
        $this->assertCount(2, $signedIn->reading->actions);

        Http::assertSent(static fn (Request $request): bool => str_ends_with($request->url(), '/token')
            && $request['code_verifier'] !== ''
            && $request['resource'] === self::SERVER_URL);
    }

    public function test_a_return_with_another_state_signs_nothing_in(): void
    {
        [$drafts, $draft] = $this->leave();

        $this->get(route('integrations.remote-sign-in.return', [
            'code' => 'a-code',
            'state' => 'someone-elses',
        ]))->assertRedirect(route('integrations.index'));

        $this->assertTrue($drafts->get($draft->id)->signIn->isEmpty());

        Http::assertNotSent(static fn (Request $request): bool => str_ends_with($request->url(), '/token'));
    }

    public function test_a_user_signs_in_with_the_client_they_made_where_the_journal_cannot_make_one(): void
    {
        $this->actor();

        $this->playServer(openSignIn: new Some([
            'registration_endpoint' => null,
            'token_endpoint_auth_methods_supported' => ['client_secret_post'],
        ]));

        $reading = $this->app->make(ServiceReader::class)->readServer(self::SERVER_URL);
        $drafts = $this->drafts();

        $drafts->keep(ServiceDraftData::from([
            'id' => 'a-draft',
            'reading' => $reading,
            'accountId' => '01mafc25d7403qhxxaz42401q4',
        ]));

        $page = $this->post(route('integrations.services.remote-sign-in', 'a-draft'), [
            'client' => 'my-client',
            'secret' => 'fake-client-secret',
            'scopes' => 'mail.read mail.draft',
        ])->headers->get('Location');

        parse_str((string) parse_url((string) $page, PHP_URL_QUERY), $query);

        $this->assertTrue($reading->needsOwnClient);
        $this->assertSame('my-client', $query['client_id']);
        $this->assertSame('mail.read mail.draft', $query['scope']);

        $this->get(route('integrations.remote-sign-in.return', [
            'code' => 'a-code',
            'state' => $query['state'],
        ]))->assertRedirect(route('integrations.index'));

        $signedIn = $drafts->get('a-draft');
        $service = $signedIn->toService('Mail', ActionChoiceData::from(['isAll' => true, 'except' => []]));

        $this->assertSame('my-client', $signedIn->signIn->get()->grant->get()->clientId);
        $this->assertSame('fake-client-secret', $signedIn->signIn->get()->grant->get()->clientSecret->get());
        $this->assertCount(1, $service->definition->signIn);

        Http::assertSent(static fn (Request $request): bool => str_ends_with($request->url(), '/token')
            && $request['client_secret'] === 'fake-client-secret');
    }

    /**
     * Sends the browser to the server's page, and gives what the page is asked.
     *
     * @return array{ServiceDraftCache, ServiceDraftData, array<string, string>}
     */
    private function leave(): array
    {
        $this->actor();

        $this->playServer(wantsSignIn: true);

        $drafts = $this->drafts();

        $draft = ServiceDraftData::from([
            'id' => 'a-draft',
            'reading' => $this->app->make(ServiceReader::class)->readServer(self::SERVER_URL),
            'accountId' => 'an-account',
        ]);

        $drafts->keep($draft);

        $page = $this->post(route('integrations.services.remote-sign-in', $draft->id))->headers->get('Location');

        $this->assertStringStartsWith('https://login.weather.example/authorize?', (string) $page);

        parse_str((string) parse_url((string) $page, PHP_URL_QUERY), $query);

        return [$drafts, $draft, $query];
    }
}
