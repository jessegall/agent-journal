<?php

declare(strict_types=1);

namespace App\Connections\Integrations;

use App\Connections\Integrations\Enums\AttemptPhase;
use App\Models\Connections\ConnectAttempt;
use App\Models\Connections\IntegrationAccount;
use App\Models\Connections\IntegrationCandidate;
use Carbon\CarbonImmutable;

/**
 * The bounded background round of Connect: what a restart, a crash or a passed deadline left behind is settled, one
 * batch of each kind per round. It reads and changes rows of every owner but notifies nobody of another owner's data.
 */
final readonly class ReconcileIntegrations
{
    // A grant that never became an account is kept this long before its sealed file goes.
    public const int CLEANUP_GRACE_MINUTES = 60;

    public function __construct(
        private CallbackIngress $ingress,
        private IntegrationRevocations $revocations,
        private IntegrationCandidates $candidates,
        private IntegrationSecrets $secrets,
    ) {}

    public function reconcile(CarbonImmutable $now): void
    {
        $this->settleStranded($now);
        $this->expireAttempts($now);
        $this->releaseClaims($now);
        $this->retireCandidates($now);
        $this->revocations->revokeDue($now);
        $this->ingress->closeWithoutDemand($now);
    }

    /**
     * An exchange a crash cut off is taken up from its sealed file, or ends uncertain.
     */
    private function settleStranded(CarbonImmutable $now): void
    {
        foreach (IntegrationCandidate::findStranded($now) as $candidate) {
            $this->candidates->recover($candidate, $candidate->attempt);
        }
    }

    private function expireAttempts(CarbonImmutable $now): void
    {
        foreach (ConnectAttempt::findOverdue($now) as $attempt) {
            $attempt->end(AttemptPhase::Expired, 'The connection was not finished in time; start it again.');
            $this->ingress->release($attempt->id, $now);
        }
    }

    private function releaseClaims(CarbonImmutable $now): void
    {
        foreach (IntegrationAccount::findWithExpiredClaim($now) as $account) {
            $account->releaseRefresh((string) $account->refresh_claim);
        }
    }

    private function retireCandidates(CarbonImmutable $now): void
    {
        foreach (IntegrationCandidate::findCleanupDue($now->subMinutes(self::CLEANUP_GRACE_MINUTES)) as $candidate) {
            $this->secrets->retire($candidate->reserved_secret_ref);
            $candidate->markRetired();
        }
    }
}
