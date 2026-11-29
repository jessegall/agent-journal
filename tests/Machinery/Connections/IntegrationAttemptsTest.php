<?php

declare(strict_types=1);

namespace Tests\Machinery\Connections;

use App\Connections\Exceptions\IntegrationAttemptRefused;
use App\Connections\Integrations\Enums\AttemptPhase;
use App\Connections\Integrations\Enums\IntegrationAccountStatus;
use App\Events\Connections\IntegrationAttemptChanged;
use App\Models\Connections\ConnectAttempt;
use App\Models\Connections\ExternalAuthorization;
use App\Models\Connections\IntegrationAccount;
use App\Models\Connections\IntegrationApplication;
use App\Models\Connections\IntegrationCandidate;
use App\Support\ActorReference;
use Carbon\CarbonImmutable;
use Tests\Support\Connections\ArrangesConnectAttempts;
use Tests\Support\Entries\Attributes\TestsMachinery;
use Tests\Support\RefreshHookDatabase;
use Tests\TestCase;

/**
 * A Connect attempt, its application and the account it makes are kept keyed and owner-bound: a request id answers one
 * attempt, a return exchanges once, another owner never takes a grant family, a stale generation changes nothing, and
 * the facts carry no secret.
 */
#[TestsMachinery(ConnectAttempt::class)]
final class IntegrationAttemptsTest extends TestCase
{
    use ArrangesConnectAttempts;
    use RefreshHookDatabase;

    private ActorReference $owner;

    private IntegrationApplication $application;

    protected function setUp(): void
    {
        parent::setUp();

        $this->owner = $this->connectOwner();
        $this->application = $this->connectApplication();
    }

    public function test_one_request_id_answers_one_attempt_and_another_payload_under_it_is_refused(): void
    {
        $first = $this->reserve('request-1', 'fingerprint-a');

        $this->assertSame($first->id, $this->reserve('request-1', 'fingerprint-a')->id);
        $this->assertThrows(fn () => $this->reserve('request-1', 'fingerprint-b'), IntegrationAttemptRefused::class);
        $this->assertSame(1, ConnectAttempt::query()->count());
    }

    public function test_a_return_exchanges_once_and_only_with_its_own_state_and_browser(): void
    {
        $attempt = $this->consenting();
        $now = CarbonImmutable::now();

        $this->assertThrows(fn () => $attempt->startExchanging(hash('sha256', 'other-state'), hash('sha256', 'browser'), 'claim-1', $now), IntegrationAttemptRefused::class);
        $attempt->startExchanging(hash('sha256', 'state'), hash('sha256', 'browser'), 'claim-1', $now);

        $this->assertSame(AttemptPhase::Exchanging, $attempt->fresh()?->phase);
        $this->assertThrows(fn () => $attempt->startExchanging(hash('sha256', 'state'), hash('sha256', 'browser'), 'claim-2', $now), IntegrationAttemptRefused::class);
        $this->assertSame('claim-1', $attempt->fresh()?->claim_id);
    }

    public function test_a_return_after_the_deadline_exchanges_nothing(): void
    {
        $attempt = $this->consenting();

        $this->assertThrows(
            fn () => $attempt->startExchanging(hash('sha256', 'state'), hash('sha256', 'browser'), 'claim-1', CarbonImmutable::now()->addMinutes(ConnectAttempt::MINUTES + 1)),
            IntegrationAttemptRefused::class,
        );
        $this->assertSame(AttemptPhase::AwaitingConsent, $attempt->fresh()?->phase);
    }

    public function test_another_owner_never_takes_a_grant_family_already_held(): void
    {
        ExternalAuthorization::create($this->owner, 'https://gitlab.com', 'client-1', '42', ExternalAuthorization::NO_TENANT);

        $this->assertThrows(
            fn () => ExternalAuthorization::create(ActorReference::forUser('01JOTHER000000000000000002'), 'https://gitlab.com', 'client-1', '42', ExternalAuthorization::NO_TENANT),
            IntegrationAttemptRefused::class,
        );
        $this->assertSame($this->owner->id, ExternalAuthorization::query()->sole()->owner_id);
    }

    public function test_a_new_grant_raises_the_generation_and_a_stale_disconnect_changes_nothing(): void
    {
        $authorization = ExternalAuthorization::create($this->owner, 'https://gitlab.com', 'client-1', '42', ExternalAuthorization::NO_TENANT);
        IntegrationAccount::create($this->owner, $this->application, $authorization, 'ada', ['repository.read'], 'grant-1');
        $account = IntegrationAccount::create($this->owner, $this->application, $authorization, 'ada', ['repository.read'], 'grant-2');

        $this->assertSame(2, $account->generation);
        $this->assertThrows(fn () => $account->disconnect(1), IntegrationAttemptRefused::class);
        $this->assertSame(IntegrationAccountStatus::Active, $account->fresh()?->status);

        $account->disconnect(2);
        $this->assertSame(IntegrationAccountStatus::Disconnecting, $account->fresh()?->status);
        $this->assertSame(1, IntegrationAccount::query()->count());
    }

    public function test_a_candidate_is_reserved_once_with_a_reference_the_server_made(): void
    {
        $attempt = $this->consenting();

        $first = IntegrationCandidate::create($attempt, $this->application->approved_policy_digest);

        $this->assertSame($first->reserved_secret_ref, IntegrationCandidate::create($attempt, $this->application->approved_policy_digest)->reserved_secret_ref);
        $this->assertStringStartsWith('grant-', $first->reserved_secret_ref);
    }

    public function test_an_attempt_fact_carries_only_the_attempt_its_owner_and_its_phase(): void
    {
        $parameters = new \ReflectionMethod(IntegrationAttemptChanged::class, '__construct')->getParameters();

        $this->assertSame(['attemptId', 'ownerId', 'phase'], array_map(fn ($parameter) => $parameter->getName(), $parameters));
    }

    private function reserve(string $requestId, string $fingerprint): ConnectAttempt
    {
        return $this->connectAttempt($requestId, $fingerprint);
    }

    private function consenting(): ConnectAttempt
    {
        $attempt = $this->reserve('request-1', 'fingerprint-a');
        $attempt->bindBrowser(hash('sha256', 'browser'));
        $attempt->awaitConsent(hash('sha256', 'state'), hash('sha256', 'browser'), 'verifier-ref');

        return $attempt;
    }
}
