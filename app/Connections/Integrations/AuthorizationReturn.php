<?php

declare(strict_types=1);

namespace App\Connections\Integrations;

use App\Connections\Exceptions\IntegrationAttemptRefused;
use App\Connections\Exceptions\IntegrationExchangeFailed;
use App\Connections\Exceptions\IntegrationPolicyChanged;
use App\Connections\Integrations\Enums\AttemptPhase;
use App\Models\Connections\ConnectAttempt;
use App\Models\Connections\IntegrationApplication;
use App\Models\Connections\IntegrationCandidate;
use Carbon\CarbonImmutable;
use Illuminate\Container\Attributes\Config;
use Illuminate\Support\Str;

/**
 * A provider sending the browser back after consent: the return must name the attempt's own state, come to its exact
 * address and carry its browser's cookie before anything is done with it, a denial included. A valid code is claimed
 * once, exchanged outside any lock under the approved policy, sealed before its identity is read, and the attempt then
 * waits for its owner's confirmation; a failure leaves no account and hands the grant to cleanup.
 */
final readonly class AuthorizationReturn
{
    public function __construct(
        private ConnectPolicies $policies,
        private IntegrationApprovals $approvals,
        private IntegrationSecrets $secrets,
        private IntegrationCandidates $candidates,
        private AuthorizationExchange $exchange,
        private IntegrationIdentity $identity,
        private IntegrationRegistry $registry,
        private CallbackIngress $ingress,
        #[Config('journal.integrations.callback_origin')]
        private string $callbackOrigin,
    ) {}

    /**
     * Handles the return and answers how it ended, for the fixed receipt page; nothing of the provider's answer is in it.
     *
     * @param  array<string, string>  $query
     * @param  array<string, string>  $cookies
     */
    public function receive(
        string $module,
        string $stage,
        array $query,
        array $cookies,
        CarbonImmutable $now,
    ): AttemptPhase {
        $attempt = ConnectAttempt::findByState($query['state'] ?? '')
            ?? throw IntegrationAttemptRefused::stateMismatch();
        $browser = $cookies[BrowserHandoff::COOKIE_PREFIX.$attempt->id]
            ?? throw IntegrationAttemptRefused::browserMismatch();
        $expected = CallbackAddress::at($this->callbackOrigin)->returnFor($attempt->provider, 'authorization');

        if ($module !== $attempt->provider || $stage !== 'authorization' || $attempt->redirect_uri !== $expected) {
            throw IntegrationAttemptRefused::stateMismatch();
        }

        if (isset($query['error'])) {
            return $this->deny($attempt, $query['state'], $browser, $now);
        }

        $code = $query['code'] ?? throw IntegrationAttemptRefused::stateMismatch();
        $application = IntegrationApplication::query()->findOrFail($attempt->application_id);
        $claimId = strtolower((string) Str::ulid());
        $attempt->startExchanging(hash('sha256', $query['state']), hash('sha256', $browser), $claimId, $now);
        $candidate = $this->candidates->reserve($attempt, $application->approved_policy_digest);

        try {
            $this->exchangeFor($attempt, $application, $candidate, $code, $now);
        } catch (IntegrationExchangeFailed|IntegrationPolicyChanged $failure) {
            $attempt->end(AttemptPhase::Uncertain, $failure->getMessage());
            $candidate->queueCleanup($failure->getMessage());
            $this->ingress->release($attempt->id, $now);
        }

        return $attempt->fresh()->phase ?? AttemptPhase::Uncertain;
    }

    private function deny(ConnectAttempt $attempt, string $state, string $browser, CarbonImmutable $now): AttemptPhase
    {
        $isOwnReturn = hash_equals((string) $attempt->state_digest, hash('sha256', $state))
            && hash_equals((string) $attempt->browser_digest, hash('sha256', $browser));

        if (! $isOwnReturn) {
            throw IntegrationAttemptRefused::browserMismatch();
        }

        $attempt->end(AttemptPhase::Denied, 'The provider did not grant access.');
        $this->ingress->release($attempt->id, $now);

        return AttemptPhase::Denied;
    }

    private function exchangeFor(
        ConnectAttempt $attempt,
        IntegrationApplication $application,
        IntegrationCandidate $candidate,
        string $code,
        CarbonImmutable $now,
    ): void {
        $policy = $this->policies->policyOf($application, $attempt->redirect_uri);
        $definition = $this->registry->get($attempt->provider)->definition;

        $exchange = function (IntegrationPolicy $approved) use (
            $attempt,
            $application,
            $candidate,
            $code,
            $definition,
            $now,
        ): void {
            $grant = $this->exchange->exchange(
                $approved,
                $this->secrets->value((string) $application->secret_ref, $application->id),
                $code,
                $attempt->redirect_uri,
                $this->secrets->value((string) $attempt->verifier_ref, $attempt->id),
            );
            $this->candidates->stage($candidate, $attempt, $grant);
            $who = $this->identity->read($approved, $definition, $grant->accessToken);
            $candidate->recordIdentity($who['subject'], $who['tenant'], $who['label'], $now);
            $attempt->awaitConfirmation();
        };

        $this->approvals->borrow($application->approved_policy_digest, $policy, $exchange);
    }
}
