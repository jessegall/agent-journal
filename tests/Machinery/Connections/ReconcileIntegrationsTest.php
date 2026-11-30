<?php

declare(strict_types=1);

namespace Tests\Machinery\Connections;

use App\Connections\Integrations\Enums\AttemptPhase;
use App\Connections\Integrations\Enums\CandidateStatus;
use App\Connections\Integrations\Enums\IntegrationAccountStatus;
use App\Connections\Integrations\ReconcileIntegrations;
use App\Contracts\Events\UserScopedFact;
use App\Events\Connections\IntegrationAccountChanged;
use App\Events\Connections\IntegrationAttemptChanged;
use App\Models\Connections\ExternalAuthorization;
use App\Models\Connections\IntegrationAccount;
use App\Models\Connections\IntegrationCandidate;
use Carbon\CarbonImmutable;
use Tests\Support\Connections\ArrangesConnectAttempts;
use Tests\Support\Entries\Attributes\TestsMachinery;
use Tests\Support\RefreshHookDatabase;
use Tests\TestCase;

/**
 * The background round of Connect settles what a restart or a passed deadline left: an unfinished attempt past its deadline expires, a stale renewal claim is let go, a grant that never
 * became an account is retired after its grace, and its facts reach only their owner's pages.
 */
#[TestsMachinery(ReconcileIntegrations::class)]
final class ReconcileIntegrationsTest extends TestCase
{
    use ArrangesConnectAttempts;
    use RefreshHookDatabase;

    public function test_an_unfinished_attempt_past_its_deadline_expires(): void
    {
        $attempt = $this->connectAttempt('01JREQUEST0000000000000001');

        $this->app->make(ReconcileIntegrations::class)->reconcile(CarbonImmutable::now()->addMinutes(11));

        $this->assertSame(AttemptPhase::Expired, $attempt->fresh()?->phase);
    }

    public function test_a_renewal_claim_past_its_deadline_is_let_go(): void
    {
        $now = CarbonImmutable::now();
        $authorization = ExternalAuthorization::create($this->connectOwner(), 'https://gitlab.com', 'client-1', '42', ExternalAuthorization::NO_TENANT);
        $account = IntegrationAccount::create($this->connectOwner(), $this->connectApplication(), $authorization, 'ada', ['read_api'], 'grant-1');
        $account->claimRefresh('claim-a', $now, $now->addMinute());

        $this->app->make(ReconcileIntegrations::class)->reconcile($now->addMinutes(2));

        $this->assertNull($account->fresh()?->refresh_claim);
        $this->assertSame(IntegrationAccountStatus::Active, $account->fresh()?->status);
    }

    public function test_a_grant_that_never_became_an_account_is_retired_after_its_grace(): void
    {
        $attempt = $this->connectAttempt('01JREQUEST0000000000000001');
        $candidate = IntegrationCandidate::create($attempt, $this->connectApplication()->approved_policy_digest);
        $candidate->queueCleanup('denied');
        $now = CarbonImmutable::now();

        $this->app->make(ReconcileIntegrations::class)->reconcile($now);
        $this->assertSame(CandidateStatus::Cleanup, $candidate->fresh()?->status);

        $this->app->make(ReconcileIntegrations::class)->reconcile($now->addMinutes(ReconcileIntegrations::CLEANUP_GRACE_MINUTES + 1));
        $this->assertSame(CandidateStatus::Retired, $candidate->fresh()?->status);
    }

    public function test_connect_facts_reach_only_their_owner(): void
    {
        $owner = $this->connectOwner()->id;

        $this->assertInstanceOf(UserScopedFact::class, new IntegrationAttemptChanged('attempt', $owner, AttemptPhase::Reserved));
        $this->assertInstanceOf(UserScopedFact::class, new IntegrationAccountChanged('account', $owner, IntegrationAccountStatus::Active));
    }

    public function test_the_operator_round_prints_counts_only(): void
    {
        $this->connectAttempt('01JREQUEST0000000000000001')->end(AttemptPhase::Refused, 'The provider refused.');

        $this->artisan('integrations:reconcile')
            ->expectsOutputToContain('refused')
            ->expectsOutputToContain('Remote cleanup waiting: 0')
            ->doesntExpectOutputToContain('The provider refused.')
            ->assertSuccessful();
    }
}
