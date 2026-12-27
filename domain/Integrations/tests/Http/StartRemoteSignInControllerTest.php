<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Http;

use App\Engine\Options\Some;
use Domain\Integrations\Data\ActionChoiceData;
use Domain\Integrations\Data\ServiceDraftData;
use Domain\Integrations\Http\Controllers\StartRemoteSignInController;
use Domain\Integrations\Support\ServiceReader;
use Domain\Integrations\Tests\Support\PlaysRemoteServer;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(StartRemoteSignInController::class)]
final class StartRemoteSignInControllerTest extends EngineTestCase
{
    use PlaysRemoteServer;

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

        $this->assertTrue($reading->needsGivenClient);
        $this->assertSame('my-client', $query['client_id']);
        $this->assertSame('mail.read mail.draft', $query['scope']);

        $this->get(route('integrations.remote-sign-in.return', [
            'code' => 'a-code',
            'state' => $query['state'],
        ]))->assertRedirect(route('integrations.index'));

        $signedIn = $drafts->get('a-draft');
        $service = $signedIn->toService('Mail', ActionChoiceData::from(['isAll' => true]));

        $this->assertSame('my-client', $signedIn->signIn->get()->grant->get()->clientId);
        $this->assertSame('fake-client-secret', $signedIn->signIn->get()->grant->get()->clientSecret->get());
        $this->assertCount(1, $service->definition->signIn);

        Http::assertSent(static fn (Request $request): bool => str_ends_with($request->url(), '/token')
            && $request['client_secret'] === 'fake-client-secret');
    }
}
