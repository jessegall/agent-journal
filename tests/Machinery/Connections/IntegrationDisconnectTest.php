<?php

declare(strict_types=1);

namespace Tests\Machinery\Connections;

use App\Connections\Exceptions\IntegrationAttemptRefused;
use App\Connections\Exceptions\IntegrationRefreshPending;
use App\Connections\Integrations\ClientConsentGate;
use App\Connections\Integrations\ConnectPolicies;
use App\Connections\Integrations\Enums\AttemptPhase;
use App\Connections\Integrations\Enums\IntegrationAccountStatus;
use App\Connections\Integrations\Enums\RevocationStatus;
use App\Connections\Integrations\GrantBundle;
use App\Connections\Integrations\IntegrationApprovals;
use App\Connections\Integrations\IntegrationRevocations;
use App\Connections\Integrations\IntegrationSecrets;
use App\Connections\Integrations\IntegrationTokens;
use App\Connections\Integrations\Values\InstanceBase;
use App\Models\Connections\ExternalAuthorization;
use App\Models\Connections\IntegrationAccount;
use App\Models\Connections\IntegrationApplication;
use App\Models\Connections\IntegrationRevocation;
use Carbon\CarbonImmutable;
use Illuminate\Filesystem\Filesystem;
use Tests\Support\Connections\ArrangesConnectAttempts;
use Tests\Support\Entries\Attributes\TestsMachinery;
use Tests\Support\RefreshHookDatabase;
use Tests\TestCase;

/**
 * A disconnect stops local use at once and queues the provider-side cleanup before any remote call: a repeated
 * disconnect answers where it stands, a renewal that lost to it is revoked with the rest, a pending cleanup keeps its
 * client from new consent, and a cleanup waits for live consent to drain.
 */
#[TestsMachinery(IntegrationRevocations::class)]
final class IntegrationDisconnectTest extends TestCase
{
    use ArrangesConnectAttempts;
    use RefreshHookDatabase;

    private string $root;

    private IntegrationApplication $application;

    private IntegrationAccount $account;

    protected function setUp(): void
    {
        parent::setUp();

        $this->root = sys_get_temp_dir().'/integration-disconnect-'.bin2hex(random_bytes(6));
        mkdir($this->root, 0o700, true);
        config([
            'journal.files.places.integration-secrets' => $this->root,
            'journal.integrations.secrets_key' => base64_encode(str_repeat('k', SODIUM_CRYPTO_AEAD_XCHACHA20POLY1305_IETF_KEYBYTES)),
        ]);
        $this->application = $this->connectApplication();
        $policy = $this->app->make(ConnectPolicies::class)->policyFor('gitlab', InstanceBase::fromHttps('https://gitlab.com'), 'client-1', self::CALLBACK);
        $this->application->recordRegistration('client-1', 'client-1', '', 'client-secret-1', $this->app->make(IntegrationApprovals::class)->approve($policy));
        $authorization = ExternalAuthorization::create($this->connectOwner(), 'https://gitlab.com', 'client-1', '42', ExternalAuthorization::NO_TENANT);
        $this->account = IntegrationAccount::create($this->connectOwner(), $this->application, $authorization, 'ada', ['read_api'], 'grant-1');
        $grant = new GrantBundle('live-token', 'refresh-1', CarbonImmutable::now()->addHour()->getTimestamp(), ['read_api']);
        $this->app->make(IntegrationSecrets::class)->stage('grant-1', $this->application->id, 1, $grant);
    }

    protected function tearDown(): void
    {
        new Filesystem()->deleteDirectory($this->root);

        parent::tearDown();
    }

    public function test_a_disconnect_stops_every_new_use_and_queues_the_cleanup_once(): void
    {
        $now = CarbonImmutable::now();
        $revocations = $this->app->make(IntegrationRevocations::class);

        $revocations->disconnect($this->account, 1, $now);
        $revocations->disconnect($this->account->fresh() ?? $this->account, 1, $now);

        $this->assertSame(IntegrationAccountStatus::Disconnecting, $this->account->fresh()?->status);
        $this->assertSame(1, IntegrationRevocation::query()->count());
        $this->assertSame(RevocationStatus::Pending, IntegrationRevocation::query()->sole()->status);
        $this->assertThrows(
            fn () => $this->app->make(IntegrationTokens::class)->forUse($this->connectOwner(), $this->account->id, 'repository.read', fn (string $token, $policy) => $token, $now),
            IntegrationRefreshPending::class,
        );
    }

    public function test_a_renewal_cannot_publish_after_a_disconnect(): void
    {
        $now = CarbonImmutable::now();
        $this->account->claimRefresh('claim-a', $now, $now->addMinute());
        $this->app->make(IntegrationRevocations::class)->disconnect($this->account, 1, $now);

        $this->assertFalse($this->account->publishRefresh('claim-a', 'grant-2', $now->addHour()));
        $this->assertSame(1, $this->account->fresh()?->generation);
        $this->assertSame('grant-1', $this->account->fresh()?->secret_ref);
    }

    public function test_a_pending_cleanup_keeps_the_client_from_new_consent(): void
    {
        $this->app->make(IntegrationRevocations::class)->disconnect($this->account, 1, CarbonImmutable::now());

        $this->assertThrows(
            fn () => $this->app->make(ClientConsentGate::class)->reserve($this->connectOwner(), $this->connectAttempt('01JREQUEST0000000000000001')),
            IntegrationAttemptRefused::class,
        );
    }

    public function test_a_cleanup_waits_until_every_live_consent_at_its_client_drained(): void
    {
        $now = CarbonImmutable::now();
        $gate = $this->app->make(ClientConsentGate::class);
        $attempt = $this->connectAttempt('01JREQUEST0000000000000001');
        $gate->reserve($this->connectOwner(), $attempt);

        $this->assertFalse($gate->isDrained($this->application->id, $now));

        $attempt->end(AttemptPhase::Cancelled, 'You cancelled the connection.');

        $this->assertTrue($gate->isDrained($this->application->id, $now));
    }

    public function test_a_cleanup_that_cannot_run_yet_stays_pending_and_waits_longer_each_time(): void
    {
        $now = CarbonImmutable::now();
        $gate = $this->app->make(ClientConsentGate::class);
        $gate->reserve($this->connectOwner(), $this->connectAttempt('01JREQUEST0000000000000001'));
        $this->app->make(IntegrationRevocations::class)->disconnect($this->account, 1, $now);

        $this->assertSame(0, $this->app->make(IntegrationRevocations::class)->revokeDue($now));

        $revocation = IntegrationRevocation::query()->sole();
        $this->assertSame(RevocationStatus::Pending, $revocation->status);
        $this->assertSame(1, $revocation->tries);
        $this->assertTrue($revocation->due_at->isAfter($now));
        $this->assertSame(IntegrationAccountStatus::Disconnecting, $this->account->fresh()?->status);
    }

    public function test_a_reconnect_is_completed_only_by_the_same_provider_account(): void
    {
        $attempt = $this->connectAttempt('01JREQUEST0000000000000001');
        $attempt->renew($this->account);

        $this->assertTrue($attempt->accepts('42'));
        $this->assertFalse($attempt->accepts('43'));
        $this->assertTrue($this->connectAttempt('01JREQUEST0000000000000002')->accepts('43'));
    }
}
