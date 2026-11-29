<?php

declare(strict_types=1);

namespace App\Connections\Integrations;

use App\Connections\Exceptions\IntegrationRefreshPending;
use App\Connections\Integrations\Enums\IntegrationAccountStatus;
use App\Models\Connections\IntegrationAccount;
use App\Models\Connections\IntegrationApplication;
use App\Support\ActorReference;
use Carbon\CarbonImmutable;
use Closure;

/**
 * Lends an account's access token to one use: every borrow rechecks the owner, the account's status, the capability
 * asked for and the approved policy before the grant is read, and renews a grant within 90 seconds of its expiry
 * first. No tunnel is ever opened for it.
 */
final readonly class IntegrationTokens
{
    public const int RENEW_BEFORE_SECONDS = 90;

    public function __construct(
        private IntegrationRegistry $registry,
        private ConnectPolicies $policies,
        private IntegrationApprovals $approvals,
        private IntegrationSecrets $secrets,
        private IntegrationRefresh $refresh,
    ) {}

    /**
     * @template T
     *
     * @param  Closure(string, IntegrationPolicy): T  $use  receives the access token and the approved policy
     * @return T
     */
    public function forUse(
        ActorReference $owner,
        string $accountId,
        string $capability,
        Closure $use,
        CarbonImmutable $now,
    ): mixed {
        $account = IntegrationAccount::findOfOwner($accountId, $owner);
        $application = IntegrationApplication::query()->findOrFail($account->application_id);

        $isOffered = $this->registry->get($application->provider)->offers($capability);

        if ($account->status !== IntegrationAccountStatus::Active || ! $isOffered) {
            throw IntegrationRefreshPending::notUsable();
        }

        $lend = function (IntegrationPolicy $approved) use ($account, $application, $use, $now): mixed {
            $grant = $this->secrets->read($account->grantRef(), $application->id, $account->generation);

            if ($grant->expiresWithin($now, self::RENEW_BEFORE_SECONDS)) {
                $grant = $this->refresh->refresh($account, $application, $approved, $grant, $now);
            }

            return $use($grant->accessToken, $approved);
        };

        $policy = $this->policies->currentPolicyOf($application);

        return $this->approvals->borrow($application->approved_policy_digest, $policy, $lend);
    }
}
