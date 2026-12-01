<?php

declare(strict_types=1);

namespace App\Connections\Integrations;

use App\Connections\Exceptions\IntegrationExchangeFailed;
use App\Connections\Exceptions\IntegrationPolicyChanged;
use App\Connections\Exceptions\IntegrationSecretRefused;
use App\Models\Connections\GitTransferLease;
use App\Models\Connections\IntegrationAccount;
use App\Models\Connections\IntegrationApplication;
use App\Models\Connections\IntegrationRevocation;
use Carbon\CarbonImmutable;
use Illuminate\Http\Client\ConnectionException;

/**
 * Revokes queued bundles at the provider, outside any lock: each under the policy approved when it was queued, only
 * once its client's consent drained, and confirmed only by the provider's answer. An account whose last bundle is
 * revoked becomes disconnected; a provider that does not answer leaves the revocation pending, to be tried again.
 */
final readonly class IntegrationRevocations
{
    public function __construct(
        private IntegrationRegistry $registry,
        private ConnectPolicies $policies,
        private IntegrationApprovals $approvals,
        private IntegrationSecrets $secrets,
        private AuthorizationExchange $exchange,
        private ClientConsentGate $gate,
    ) {}

    /**
     * Tries every revocation that is due, and answers how many the provider confirmed.
     */
    public function revokeDue(CarbonImmutable $now): int
    {
        $revoked = 0;

        foreach (IntegrationRevocation::findDue($now) as $revocation) {
            $revoked += $this->revoke($revocation, $now) ? 1 : 0;
        }

        return $revoked;
    }

    private function revoke(IntegrationRevocation $revocation, CarbonImmutable $now): bool
    {
        if (! $this->gate->isDrained($revocation->application_id, $now)) {
            $revocation->postpone('A connection at the same client is still open; cleanup waits for it.', $now);

            return false;
        }

        $application = IntegrationApplication::query()->findOrFail($revocation->application_id);
        $account = IntegrationAccount::query()->findOrFail($revocation->account_id);

        try {
            $this->revokeRemotely($revocation, $application);
        } catch (
            IntegrationExchangeFailed|IntegrationPolicyChanged|IntegrationSecretRefused|ConnectionException $failure
        ) {
            $revocation->postpone($failure->getMessage(), $now);

            return false;
        }

        $revocation->markRevoked();
        $this->secrets->retire($revocation->secret_ref);
        $account->finishDisconnect();

        return true;
    }

    private function revokeRemotely(IntegrationRevocation $revocation, IntegrationApplication $application): void
    {
        $policy = $this->policies->currentPolicyOf($application);
        $grant = $this->secrets->read($revocation->secret_ref, $application->id, $revocation->generation);
        $clientSecret = $this->secrets->value($application->clientSecretRef(), $application->id);
        $profile = $this->registry->get($application->provider)->revokeProfile();

        $this->approvals->borrow(
            $revocation->approved_policy_digest,
            $policy,
            fn (IntegrationPolicy $approved) => $this->exchange->revoke($approved, $profile, $clientSecret, $grant),
        );
    }

    /**
     * Fences the account at once and queues the revocation of its current bundle; the remote call follows later. An
     * account of the GitHub CLI holds the owner's own gh sign-in, which is never revoked: its sealed copy goes at once.
     */
    public function disconnect(IntegrationAccount $account, int $generation, CarbonImmutable $now): void
    {
        $wasUsable = $account->status->isUsable();
        $application = IntegrationApplication::query()->findOrFail($account->application_id);
        $account->disconnect($generation);

        $heldGrant = $wasUsable && $account->secret_ref !== null;

        if ($heldGrant && $application->isFromGithubCli()) {
            $this->secrets->retire($account->secret_ref);
        } elseif ($heldGrant) {
            $digest = $application->approved_policy_digest;
            IntegrationRevocation::create($account, $account->secret_ref, $generation, $digest, $now);
        }

        foreach (GitTransferLease::findLiveOfAccount($account->id) as $lease) {
            $lease->revoke($now);
        }

        $account->finishDisconnect();
    }
}
