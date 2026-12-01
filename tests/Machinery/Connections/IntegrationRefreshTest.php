<?php

declare(strict_types=1);

namespace Tests\Machinery\Connections;

use App\Connections\Exceptions\IntegrationRefreshPending;
use App\Connections\Integrations\ConnectPolicies;
use App\Connections\Integrations\Enums\IntegrationAccountStatus;
use App\Connections\Integrations\GrantBundle;
use App\Connections\Integrations\IntegrationApprovals;
use App\Connections\Integrations\IntegrationRefresh;
use App\Connections\Integrations\IntegrationSecrets;
use App\Connections\Integrations\IntegrationTokens;
use App\Connections\Integrations\Values\InstanceBase;
use App\Models\Connections\ExternalAuthorization;
use App\Models\Connections\IntegrationAccount;
use App\Models\Connections\IntegrationApplication;
use App\Support\ActorReference;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Filesystem\Filesystem;
use Tests\Support\Connections\ArrangesConnectAttempts;
use Tests\Support\Entries\Attributes\TestsMachinery;
use Tests\Support\RefreshHookDatabase;
use Tests\TestCase;

/**
 * An account's grant is borrowed and renewed one generation at a time:
 * one borrower claims a renewal while the others read the grant it publishes, a publish loses to a disconnect or a
 * newer claim, a grant that cannot renew asks the owner to connect again, and every borrow rechecks its owner.
 */
#[TestsMachinery(IntegrationRefresh::class)]
final class IntegrationRefreshTest extends TestCase
{
    use ArrangesConnectAttempts;
    use RefreshHookDatabase;

    private string $root;

    private IntegrationApplication $application;

    private IntegrationAccount $account;

    protected function setUp(): void
    {
        parent::setUp();

        $this->root = sys_get_temp_dir().'/integration-refresh-'.bin2hex(random_bytes(6));
        mkdir($this->root, 0o700, true);
        config([
            'journal.files.places.integration-secrets' => $this->root,
            'journal.integrations.secrets_key' => base64_encode(str_repeat('k', SODIUM_CRYPTO_AEAD_XCHACHA20POLY1305_IETF_KEYBYTES)),
        ]);
        $this->application = $this->registeredApplication();
        $authorization = ExternalAuthorization::create($this->connectOwner(), 'https://gitlab.com', 'client-1', '42', ExternalAuthorization::NO_TENANT);
        $this->account = IntegrationAccount::create($this->connectOwner(), $this->application, $authorization, 'ada', ['read_api'], 'grant-1');
    }

    protected function tearDown(): void
    {
        new Filesystem()->deleteDirectory($this->root);

        parent::tearDown();
    }

    public function test_only_one_borrower_claims_a_renewal_and_the_others_read_the_published_grant(): void
    {
        $now = CarbonImmutable::now();
        $this->stageGrant('grant-1', 1, 'old-token', $now->addSeconds(30));

        $this->assertTrue($this->account->claimRefresh('claim-a', $now, $now->addMinute()));
        $this->assertFalse(IntegrationAccount::query()->findOrFail($this->account->id)->claimRefresh('claim-b', $now, $now->addMinute()));

        $grant = $this->app->make(IntegrationRefresh::class)->refresh(
            IntegrationAccount::query()->findOrFail($this->account->id),
            $this->application,
            $this->app->make(ConnectPolicies::class)->policyOf($this->application, self::CALLBACK),
            $this->app->make(IntegrationSecrets::class)->read('grant-1', $this->application->id, 1),
            $now,
        );

        $this->assertSame('old-token', $grant->accessToken);
        $this->assertSame('claim-a', $this->account->fresh()?->refresh_claim);
    }

    public function test_a_claim_past_its_deadline_is_taken_over(): void
    {
        $now = CarbonImmutable::now();
        $this->account->claimRefresh('claim-a', $now, $now->addMinute());

        $this->assertTrue($this->account->claimRefresh('claim-b', $now->addMinutes(2), $now->addMinutes(3)));
        $this->assertSame('claim-b', $this->account->fresh()?->refresh_claim);
    }

    public function test_a_publish_loses_to_a_disconnect_and_to_a_newer_claim(): void
    {
        $now = CarbonImmutable::now();
        $this->account->claimRefresh('claim-a', $now, $now->addMinute());
        $this->account->claimRefresh('claim-b', $now->addMinutes(2), $now->addMinutes(3));

        $this->assertFalse($this->account->publishRefresh('claim-a', 'grant-2', $now->addHour()));

        $this->account->disconnect(1);

        $this->assertFalse($this->account->publishRefresh('claim-b', 'grant-2', $now->addHour()));
        $this->assertSame(1, $this->account->fresh()?->generation);
        $this->assertSame('grant-1', $this->account->fresh()?->secret_ref);
    }

    public function test_a_published_renewal_raises_the_generation_and_frees_the_claim(): void
    {
        $now = CarbonImmutable::now();
        $this->account->claimRefresh('claim-a', $now, $now->addMinute());

        $this->assertTrue($this->account->publishRefresh('claim-a', 'grant-2', $now->addHour()));

        $fresh = $this->account->fresh();
        $this->assertSame(2, $fresh?->generation);
        $this->assertSame('grant-2', $fresh?->secret_ref);
        $this->assertNull($fresh?->refresh_claim);
    }

    public function test_a_grant_that_cannot_renew_asks_the_owner_to_connect_again_and_is_no_longer_lent(): void
    {
        $now = CarbonImmutable::now();
        $this->stageGrant('grant-1', 1, 'old-token', $now->addSeconds(30), null);
        $tokens = $this->app->make(IntegrationTokens::class);
        $borrow = fn () => $tokens->forUse($this->connectOwner(), $this->account->id, 'repository.read', fn (string $token, $policy) => $token, $now);

        $this->assertThrows($borrow, IntegrationRefreshPending::class);
        $this->assertSame(IntegrationAccountStatus::ReconnectRequired, $this->account->fresh()?->status);
        $this->assertThrows($borrow, IntegrationRefreshPending::class);
    }

    public function test_a_borrow_lends_a_fresh_grant_to_its_owner_only_and_for_a_declared_capability(): void
    {
        $now = CarbonImmutable::now();
        $this->stageGrant('grant-1', 1, 'live-token', $now->addHour());
        $tokens = $this->app->make(IntegrationTokens::class);
        $lend = fn (ActorReference $owner, string $capability) => $tokens->forUse($owner, $this->account->id, $capability, fn (string $token, $policy) => $token, $now);

        $this->assertSame('live-token', $lend($this->connectOwner(), 'repository.read'));
        $this->assertThrows(fn () => $lend($this->connectOwner(), 'issue.lookup'), IntegrationRefreshPending::class);
        $this->assertThrows(fn () => $lend(ActorReference::forUser('01JOTHER000000000000000002'), 'repository.read'), ModelNotFoundException::class);
        $this->assertSame(1, $this->account->fresh()?->generation);
    }

    private function registeredApplication(): IntegrationApplication
    {
        $application = $this->connectApplication();
        $policy = $this->app->make(ConnectPolicies::class)->policyFor('gitlab', InstanceBase::fromHttps('https://gitlab.com'), 'client-1', self::CALLBACK);
        $digest = $this->app->make(IntegrationApprovals::class)->approve($policy);
        $application->recordRegistration('client-1', 'client-1', '', 'client-secret-1', $digest);

        return $application;
    }

    private function stageGrant(string $reference, int $generation, string $token, CarbonImmutable $expiresAt, string|null $refreshToken = 'refresh-1'): void
    {
        $grant = new GrantBundle($token, $refreshToken, $expiresAt->getTimestamp(), ['read_api']);
        $this->app->make(IntegrationSecrets::class)->stage($reference, $this->application->id, $generation, $grant);
    }
}
