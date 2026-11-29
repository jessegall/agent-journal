<?php

declare(strict_types=1);

namespace Tests\Machinery\Connections;

use App\Connections\Exceptions\IntegrationAttemptRefused;
use App\Connections\Integrations\AuthorizationReturn;
use App\Connections\Integrations\BrowserHandoff;
use App\Connections\Integrations\Commands\CancelIntegration\CancelIntegrationCommand;
use App\Connections\Integrations\Commands\ConfirmIntegration\ConfirmIntegrationCommand;
use App\Connections\Integrations\Commands\SaveIntegrationApplication\SaveIntegrationApplicationCommand;
use App\Connections\Integrations\Commands\StartIntegration\StartIntegrationCommand;
use App\Connections\Integrations\Enums\AttemptPhase;
use App\Connections\Integrations\IntegrationSecrets;
use App\Models\Connections\ConnectAttempt;
use App\Models\Connections\IntegrationApplication;
use App\Support\ActorReference;
use Carbon\CarbonImmutable;
use Illuminate\Filesystem\Filesystem;
use Symfony\Component\HttpFoundation\Cookie;
use Tests\Support\RefreshHookDatabase;
use Tests\TestCase;

/**
 * A Connect goes from the owner's tab to the provider only through its one-use steps (doc 169 revision 5, sections 7,
 * 12 and story book 24): two attempts keep separate cookies, a copied link or another browser's cookie spends nothing,
 * the owner's own session confirms the handoff, and a denial or a replayed return ends or claims nothing more.
 */
final class ConnectFlowTest extends TestCase
{
    use RefreshHookDatabase;

    private const string ORIGIN = 'https://callbacks.journal.example';

    private string $secrets;

    protected function setUp(): void
    {
        parent::setUp();

        $this->secrets = sys_get_temp_dir().'/connect-flow-'.bin2hex(random_bytes(6));
        mkdir($this->secrets, 0o700, true);
        config([
            'journal.integrations.callback_origin' => self::ORIGIN,
            'journal.integrations.callback_gateway' => '',
            'journal.files.places.integration-secrets' => $this->secrets,
            'journal.integrations.secrets_key' => base64_encode(str_repeat('k', SODIUM_CRYPTO_AEAD_XCHACHA20POLY1305_IETF_KEYBYTES)),
        ]);
        $this->journal->owner();
    }

    protected function tearDown(): void
    {
        new Filesystem()->deleteDirectory($this->secrets);

        parent::tearDown();
    }

    public function test_the_same_request_answers_the_same_attempt_and_a_new_first_step(): void
    {
        $first = $this->start('01JREQUEST0000000000000001');
        $again = $this->start('01JREQUEST0000000000000001');

        $this->assertStringStartsWith(self::ORIGIN.'/integrations/callback/handoff/', $first);
        $this->assertNotSame($first, $again);
        $this->assertSame(1, ConnectAttempt::query()->count());
    }

    public function test_a_handoff_link_works_once(): void
    {
        $ticket = $this->ticketOf($this->start('01JREQUEST0000000000000001'));

        $this->handoff()->handoff($ticket, CarbonImmutable::now());

        $this->assertThrows(fn () => $this->handoff()->handoff($ticket, CarbonImmutable::now()), IntegrationAttemptRefused::class);
    }

    public function test_only_the_owner_who_started_it_passes_the_challenge(): void
    {
        [$challenge] = $this->handoff()->handoff($this->ticketOf($this->start('01JREQUEST0000000000000001')), CarbonImmutable::now());
        $ticket = $this->ticketOf($challenge);

        $this->assertThrows(
            fn () => $this->handoff()->challenge($ticket, 'user', '01JSTRANGER000000000000001', CarbonImmutable::now()),
            IntegrationAttemptRefused::class,
        );
        $owner = ActorReference::of($this->journal->ownerUser());
        $this->assertStringStartsWith(self::ORIGIN.'/integrations/callback/continue/', $this->handoff()->challenge($ticket, $owner->type, $owner->id, CarbonImmutable::now()));
    }

    public function test_two_attempts_keep_their_own_cookies_and_neither_continues_with_the_other_s(): void
    {
        [$continueA, $cookieA] = $this->toContinue('01JREQUEST0000000000000001');
        [$continueB, $cookieB] = $this->toContinue('01JREQUEST0000000000000002');

        $this->assertNotSame($cookieA->getName(), $cookieB->getName());
        $this->assertThrows(
            fn () => $this->handoff()->continue($continueA, [$cookieB->getName() => (string) $cookieB->getValue()], CarbonImmutable::now()),
            IntegrationAttemptRefused::class,
        );

        $consent = $this->handoff()->continue($continueA, [$cookieA->getName() => (string) $cookieA->getValue()], CarbonImmutable::now());

        $this->assertStringStartsWith('https://gitlab.com/oauth/authorize?', $consent);
        $this->assertStringContainsString('code_challenge_method=S256', $consent);
        $this->assertStringContainsString('client_id=client-1', $consent);
        $this->assertSame(1, ConnectAttempt::query()->where('phase', AttemptPhase::AwaitingConsent->value)->count());
    }

    public function test_a_denial_with_the_attempt_s_own_state_and_cookie_ends_it_and_a_replay_finds_nothing(): void
    {
        [$continue, $cookie] = $this->toContinue('01JREQUEST0000000000000001');
        $consent = $this->handoff()->continue($continue, [$cookie->getName() => (string) $cookie->getValue()], CarbonImmutable::now());
        parse_str((string) parse_url($consent, PHP_URL_QUERY), $sent);
        $returns = $this->app->make(AuthorizationReturn::class);
        $query = ['state' => (string) $sent['state'], 'error' => 'access_denied'];

        $this->assertThrows(fn () => $returns->receive('gitlab', 'authorization', $query, [], CarbonImmutable::now()), IntegrationAttemptRefused::class);
        $this->assertSame(AttemptPhase::Denied, $returns->receive('gitlab', 'authorization', $query, [$cookie->getName() => (string) $cookie->getValue()], CarbonImmutable::now()));

        $replay = ['state' => (string) $sent['state'], 'code' => 'any-code'];
        $this->assertThrows(fn () => $returns->receive('gitlab', 'authorization', $replay, [$cookie->getName() => (string) $cookie->getValue()], CarbonImmutable::now()), IntegrationAttemptRefused::class);
        $this->assertSame(AttemptPhase::Denied, ConnectAttempt::query()->sole()->phase);
    }

    public function test_a_cancelled_attempt_is_never_confirmed(): void
    {
        $this->start('01JREQUEST0000000000000001');
        $attempt = ConnectAttempt::query()->sole();

        $this->journal->run(new CancelIntegrationCommand($attempt->id));

        $this->assertSame(AttemptPhase::Cancelled, $attempt->fresh()?->phase);
        $this->assertThrows(fn () => $this->journal->run(new ConfirmIntegrationCommand($attempt->id)), IntegrationAttemptRefused::class);
    }

    private function start(string $requestId): string
    {
        return $this->journal->run(new StartIntegrationCommand('gitlab', 'https://gitlab.com', strtolower($requestId)));
    }

    /**
     * The attempt's continue ticket and its browser cookie, after its handoff and its owner's challenge.
     *
     * @return array{string, Cookie}
     */
    private function toContinue(string $requestId): array
    {
        $first = $this->start($requestId);
        $this->registerClient();
        [$challenge, $cookie] = $this->handoff()->handoff($this->ticketOf($first), CarbonImmutable::now());
        $owner = ActorReference::of($this->journal->ownerUser());
        $continue = $this->handoff()->challenge($this->ticketOf($challenge), $owner->type, $owner->id, CarbonImmutable::now());

        return [$this->ticketOf($continue), $cookie];
    }

    /**
     * The owner sets up the OAuth client of their application at GitLab once, as its setup form does.
     */
    private function registerClient(): void
    {
        $application = IntegrationApplication::query()->sole();

        if ($application->isRegistered()) {
            return;
        }

        $this->app->make(IntegrationSecrets::class)->stageValue('client-secret-one', $application->id, 'client-secret');
        $this->journal->run(new SaveIntegrationApplicationCommand($application->id, 'client-1', 'client-secret-one'));
    }

    private function ticketOf(string $url): string
    {
        return basename((string) parse_url($url, PHP_URL_PATH));
    }

    private function handoff(): BrowserHandoff
    {
        return $this->app->make(BrowserHandoff::class);
    }
}
