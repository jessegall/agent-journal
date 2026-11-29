<?php

declare(strict_types=1);

namespace Tests\Machinery\Connections;

use App\Accounts\Enums\CommandEntry;
use App\Connections\Exceptions\IntegrationAttemptRefused;
use App\Connections\Integrations\BrowserHandoff;
use App\Connections\Integrations\Commands\CancelIntegration\CancelIntegrationCommand;
use App\Connections\Integrations\Commands\ConfirmIntegration\ConfirmIntegrationCommand;
use App\Connections\Integrations\Commands\PassIntegrationChallenge\PassIntegrationChallengeCommand;
use App\Connections\Integrations\Commands\PassIntegrationContinue\PassIntegrationContinueCommand;
use App\Connections\Integrations\Commands\PassIntegrationHandoff\PassIntegrationHandoffCommand;
use App\Connections\Integrations\Commands\ReceiveIntegrationReturn\ReceiveIntegrationReturnCommand;
use App\Connections\Integrations\Commands\SaveIntegrationApplication\SaveIntegrationApplicationCommand;
use App\Connections\Integrations\Commands\StartIntegration\StartIntegrationCommand;
use App\Connections\Integrations\Enums\AttemptPhase;
use App\Connections\Integrations\IntegrationSecrets;
use App\Connections\Integrations\Values\AttemptCookie;
use App\Connections\Integrations\Values\ChallengeStep;
use App\Connections\Integrations\Values\ProviderAnswer;
use App\Models\Connections\ConnectAttempt;
use App\Models\Connections\IntegrationApplication;
use App\Settings\CoreSettings;
use App\Settings\SettingRegistry;
use Illuminate\Filesystem\Filesystem;
use Symfony\Component\HttpFoundation\Cookie;
use Tests\Support\Entries\Attributes\TestsMachinery;
use Tests\Support\RefreshHookDatabase;
use Tests\TestCase;

/**
 * A Connect goes from the owner's tab to the provider only through its one-use steps: two attempts keep separate cookies, a copied link or another browser's cookie spends nothing,
 * the owner's own session confirms the handoff, and a denial or a replayed return ends or claims nothing more.
 */
#[TestsMachinery(BrowserHandoff::class)]
final class ConnectFlowTest extends TestCase
{
    use RefreshHookDatabase;

    private const string ORIGIN = 'https://callbacks.journal.example';

    private const string CALLBACK_ENTRY = 'integration callback';

    private string $secrets;

    protected function setUp(): void
    {
        parent::setUp();

        $this->secrets = sys_get_temp_dir().'/connect-flow-'.bin2hex(random_bytes(6));
        mkdir($this->secrets, 0o700, true);
        config([
            'journal.files.places.integration-secrets' => $this->secrets,
            'journal.integrations.secrets_key' => base64_encode(str_repeat('k', SODIUM_CRYPTO_AEAD_XCHACHA20POLY1305_IETF_KEYBYTES)),
        ]);
        $this->journal->owner()->setting(
            SettingRegistry::CORE,
            $this->app->make(CoreSettings::class)->tunnelAddress,
            self::ORIGIN,
        );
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
        $code = $this->codeOf($this->start('01JREQUEST0000000000000001'));

        $this->passHandoff($code);

        $this->assertThrows(fn () => $this->passHandoff($code), IntegrationAttemptRefused::class);
    }

    public function test_only_the_owner_who_started_it_passes_the_challenge(): void
    {
        $step = $this->passHandoff($this->codeOf($this->start('01JREQUEST0000000000000001')));
        $code = $this->codeOf($step->challengeAddress);
        $this->journal->user('Stranger');

        $this->assertThrows(
            fn () => $this->journal->runAs('Stranger', new PassIntegrationChallengeCommand($code)),
            IntegrationAttemptRefused::class,
        );
        $this->assertStringStartsWith(
            self::ORIGIN.'/integrations/callback/continue/',
            $this->journal->run(new PassIntegrationChallengeCommand($code)),
        );
    }

    public function test_two_attempts_keep_their_own_cookies_and_neither_continues_with_the_other_s(): void
    {
        [$continueA, $cookieA] = $this->toContinue('01JREQUEST0000000000000001');
        [$continueB, $cookieB] = $this->toContinue('01JREQUEST0000000000000002');

        $this->assertNotSame($cookieA->getName(), $cookieB->getName());
        $this->assertThrows(
            fn () => $this->passContinue($continueA, $cookieB),
            IntegrationAttemptRefused::class,
        );

        $consent = $this->passContinue($continueA, $cookieA);

        $this->assertStringStartsWith('https://gitlab.com/oauth/authorize?', $consent);
        $this->assertStringContainsString('code_challenge_method=S256', $consent);
        $this->assertStringContainsString('client_id=client-1', $consent);
        $this->assertSame(1, ConnectAttempt::query()->where('phase', AttemptPhase::AwaitingConsent->value)->count());
    }

    public function test_a_denial_with_the_attempt_s_own_state_and_cookie_ends_it_and_a_replay_finds_nothing(): void
    {
        [$continue, $cookie] = $this->toContinue('01JREQUEST0000000000000001');
        $consent = $this->passContinue($continue, $cookie);
        parse_str((string) parse_url($consent, PHP_URL_QUERY), $sent);
        $refusal = new ProviderAnswer((string) $sent['state'], '', 'access_denied');
        $cookies = AttemptCookie::listOf([$cookie->getName() => $cookie->getValue()]);

        $this->assertThrows(fn () => $this->receiveReturn($refusal, []), IntegrationAttemptRefused::class);
        $this->assertSame(AttemptPhase::Refused, $this->receiveReturn($refusal, $cookies));

        $replay = new ProviderAnswer((string) $sent['state'], 'any-code', '');
        $this->assertThrows(fn () => $this->receiveReturn($replay, $cookies), IntegrationAttemptRefused::class);
        $this->assertSame(AttemptPhase::Refused, ConnectAttempt::query()->sole()->phase);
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
     * The attempt's continue code and its browser cookie, after its handoff and its owner's challenge.
     *
     * @return array{string, Cookie}
     */
    private function toContinue(string $requestId): array
    {
        $first = $this->start($requestId);
        $this->registerClient();
        $step = $this->passHandoff($this->codeOf($first));
        $continue = $this->journal->run(new PassIntegrationChallengeCommand($this->codeOf($step->challengeAddress)));

        return [$this->codeOf($continue), $step->cookie()];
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

    private function codeOf(string $url): string
    {
        return basename((string) parse_url($url, PHP_URL_PATH));
    }

    private function passHandoff(string $code): ChallengeStep
    {
        return $this->journal->runAsJournal(CommandEntry::IntegrationCallback, self::CALLBACK_ENTRY, new PassIntegrationHandoffCommand($code));
    }

    private function passContinue(string $code, Cookie $cookie): string
    {
        $command = new PassIntegrationContinueCommand($code, AttemptCookie::listOf([$cookie->getName() => $cookie->getValue()]));

        return $this->journal->runAsJournal(CommandEntry::IntegrationCallback, self::CALLBACK_ENTRY, $command);
    }

    /**
     * @param  list<AttemptCookie>  $cookies
     */
    private function receiveReturn(ProviderAnswer $answer, array $cookies): AttemptPhase
    {
        $command = new ReceiveIntegrationReturnCommand('gitlab', 'authorization', $answer, $cookies);

        return $this->journal->runAsJournal(CommandEntry::IntegrationCallback, self::CALLBACK_ENTRY, $command);
    }
}
