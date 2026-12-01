<?php

declare(strict_types=1);

namespace App\Connections\Integrations;

use App\Bus\Enums\TransactionIsolation;
use App\Bus\Transaction;
use App\Bus\Values\TransactionOptions;
use App\Connections\Exceptions\IntegrationExchangeFailed;
use App\Connections\Exceptions\IntegrationRefreshPending;
use App\Models\Connections\IntegrationAccount;
use App\Models\Connections\IntegrationApplication;
use App\Models\Connections\IntegrationRevocation;
use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Support\Str;

/**
 * Renews an account's grant once per generation: one caller claims the refresh, exchanges the refresh token outside
 * any lock, seals the new grant under the next generation and publishes it only if its claim still holds, then
 * retires the old bundle. Other callers read the winner's grant; a final refusal asks the owner to connect again.
 */
final readonly class IntegrationRefresh
{
    // A claim not published within this time may be taken over by the next borrower.
    private const int CLAIM_SECONDS = 60;

    public function __construct(
        private AuthorizationExchange $exchange,
        private IntegrationSecrets $secrets,
        private Transaction $transaction,
    ) {}

    public function refresh(
        IntegrationAccount $account,
        IntegrationApplication $application,
        IntegrationPolicy $policy,
        GrantBundle $current,
        CarbonImmutable $now,
    ): GrantBundle {
        if ($current->refreshToken === null) {
            $account->requireReconnect('The provider gave no way to renew this grant; connect the account again.');

            throw IntegrationRefreshPending::reconnect();
        }

        $claimId = strtolower((string) Str::ulid());

        $deadline = $now->addSeconds(self::CLAIM_SECONDS);

        $claimed = $this->locked(
            $account,
            fn (IntegrationAccount $row) => $row->claimRefresh($claimId, $now, $deadline),
        );

        if (! $claimed) {
            return $this->secrets->read((string) $account->secret_ref, $application->id, $account->generation);
        }

        $clientSecret = $this->secrets->value($application->clientSecretRef(), $application->id);

        try {
            $fresh = $this->exchange->refresh($policy, $clientSecret, $current->refreshToken);
        } catch (IntegrationExchangeFailed $failure) {
            $this->keepOrFence($account, $claimId, $failure);

            throw IntegrationRefreshPending::after($failure);
        }

        return $this->publish($account, $application, $claimId, $fresh, $now);
    }

    /**
     * A final refusal asks the owner to connect again; a passing one lets the claim go for the next borrower.
     */
    private function keepOrFence(IntegrationAccount $account, string $claimId, IntegrationExchangeFailed $failure): void
    {
        if ($failure->isFinal()) {
            $account->requireReconnect($failure->getMessage());

            return;
        }

        $this->locked($account, fn (IntegrationAccount $row) => $row->releaseRefresh($claimId));
    }

    /**
     * Runs the change on the account's row, read again and locked, in a transaction of its own; the account the
     * caller holds is read again after it.
     *
     * @template T
     *
     * @param  Closure(IntegrationAccount): T  $change
     * @return T
     */
    private function locked(IntegrationAccount $account, Closure $change): mixed
    {
        $answer = $this->transaction->run(
            fn () => $change(IntegrationAccount::findLockedById($account->id)),
            TransactionOptions::isolated(TransactionIsolation::ReadCommitted),
        );

        $account->refresh();

        return $answer;
    }

    private function publish(
        IntegrationAccount $account,
        IntegrationApplication $application,
        string $claimId,
        GrantBundle $fresh,
        CarbonImmutable $now,
    ): GrantBundle {
        $previous = (string) $account->secret_ref;
        $reference = 'grant-'.strtolower((string) Str::ulid());
        $this->secrets->stage($reference, $application->id, $account->generation + 1, $fresh);

        $expiresAt = $fresh->expiresAt > 0
            ? CarbonImmutable::createFromTimestamp($fresh->expiresAt)
            : $now->addYears(10);

        $published = $this->locked(
            $account,
            fn (IntegrationAccount $row) => $row->publishRefresh($claimId, $reference, $expiresAt),
        );

        if (! $published) {
            $this->handOver($account, $application, $reference, $now);

            throw IntegrationRefreshPending::lost();
        }

        $this->secrets->retire($previous);

        return $fresh;
    }

    /**
     * A renewal that lost to a disconnect still left a live grant at the provider: it is revoked with the rest. One
     * that lost to a newer renewal is only dropped.
     */
    private function handOver(
        IntegrationAccount $account,
        IntegrationApplication $application,
        string $reference,
        CarbonImmutable $now,
    ): void {
        if ($account->status->isUsable()) {
            $this->secrets->retire($reference);

            return;
        }

        $generation = $account->generation + 1;
        IntegrationRevocation::create($account, $reference, $generation, $application->approved_policy_digest, $now);
    }
}
