<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Http;

use App\Engine\Http\Contracts\DnsHostResolver;
use App\Http\Data\DialogReferenceData;
use Domain\Integrations\Http\Controllers\ReadSentryController;
use Domain\Integrations\Http\Dialogs\ServiceSignInDialog;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Support\ServiceDraftCache;
use Domain\Integrations\Tests\Support\PlaysRemoteServer;
use Illuminate\Support\Facades\Http;
use Illuminate\Testing\TestResponse;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\NamedHostResolver;

#[TestSubject(ReadSentryController::class)]
final class ReadSentryControllerTest extends EngineTestCase
{
    use PlaysRemoteServer;

    private const string SERVER = 'https://sentry.example.com';

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $public = ['93.184.215.14'];

        $this->app->instance(DnsHostResolver::class, new NamedHostResolver([
            'sentry.example.com' => $public,
            'shop.example.com' => $public,
            'gone.example.com' => $public,
            'home.example.com' => ['192.168.1.20'],
            'tools.weather.example' => $public,
        ]));
    }

    public function test_a_server_of_ones_own_goes_on_to_its_token_with_its_own_address(): void
    {
        $this->actor();

        Http::fake([self::SERVER.'/api/0/' => Http::response(['version' => '0', 'auth' => null, 'user' => null])]);

        $this->assertSignsIn($this->read(self::SERVER.'/'));
        $this->assertSame(['Sentry', self::SERVER], $this->draftRead());
        $this->assertSame(0, IntegrationAccount::query()->count());
    }

    public function test_an_address_at_which_no_sentry_answers_is_refused_at_its_field(): void
    {
        $this->actor();
        $this->withExceptionHandling();

        Http::fake([
            'https://shop.example.com/*' => Http::response('<html></html>'),
            'https://gone.example.com/*' => Http::response('', 404),
        ]);

        $this->read('https://shop.example.com')->assertSessionHasErrors('spec');
        $this->read('https://gone.example.com')->assertSessionHasErrors('spec');
        $this->read('http://sentry.example.com')->assertSessionHasErrors('spec');
        $this->read('https://home.example.com')->assertSessionHasErrors('spec');
    }

    public function test_an_mcp_address_goes_on_to_its_sign_in_under_the_name_of_sentry(): void
    {
        $this->actor();

        $this->playServer(wantsSignIn: true);

        $this->assertSignsIn($this->read(self::SERVER_URL));
        $this->assertSame(['Sentry', self::SERVER_URL], $this->draftRead());
    }

    /**
     * Sends the address of a Sentry.
     */
    private function read(string $address): TestResponse
    {
        return $this->from(route('integrations.index'))
            ->post(route('integrations.sentry.read'), ['spec' => $address]);
    }

    /**
     * Expects the sign-in to be the next step.
     */
    private function assertSignsIn(TestResponse $response): void
    {
        $dialog = DialogReferenceData::to(ServiceSignInDialog::class);

        $response->assertSessionHasNoErrors()->assertInertiaFlash('dialog.key', $dialog->key);
    }

    /**
     * The name and the address of the service that was read last.
     *
     * @return list<string>
     */
    private function draftRead(): array
    {
        $draft = $this->app->make(ServiceDraftCache::class)->get(session('inertia.flash_data.dialog.recordId'));

        return [$draft->reading->name, $draft->destination()];
    }
}
