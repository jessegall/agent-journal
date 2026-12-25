<?php

declare(strict_types=1);

namespace Domain\Integrations\Actions;

use App\Engine\Bus\Contracts\CommandBus;
use Closure;
use Domain\Integrations\Commands\RenewSignIn\RenewSignInCommand;
use Domain\Integrations\Data\RenewSignInData;
use Domain\Integrations\Data\SavedSignInData;
use Domain\Integrations\Dto\KeyPermit;
use Domain\Integrations\Exceptions\ActionRefused;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\RemoteMcp\RemoteSignIn;
use Domain\Integrations\Support\SignInSeal;
use Illuminate\Cache\CacheManager;
use Illuminate\Contracts\Cache\LockTimeoutException;

/**
 * Opens what an action signs in with, and renews it first when the service gave it for a while only and that while is
 * over.
 */
final readonly class SignInReader
{
    /**
     * The most seconds a renewal takes.
     */
    private const int RENEWAL_SECONDS_LIMIT = 30;

    public function __construct(
        private SignInSeal $store,
        private RemoteSignIn $remote,
        private CommandBus $commands,
        private CacheManager $cache,
    ) {}

    /**
     * What the action signs in with; empty for a public service.
     *
     * @param  OfferedAction  $offered
     * @param  KeyPermit  $permit
     * @return SavedSignInData
     *
     * @throws ActionRefused when the sign-in ended, or cannot be read now
     */
    public function signInOf(OfferedAction $offered, KeyPermit $permit): SavedSignInData
    {
        if ($permit->reference->isEmpty()) {
            return SavedSignInData::from(['values' => []]);
        }

        $host = $offered->definition->host();

        foreach ($offered->tokenName as $name) {
            return $this->store->openToken($permit, $host, $name);
        }

        $signIn = $this->store->open($permit, $host);

        if (! $signIn->hasExpired()) {
            return $signIn;
        }

        return $this->underLock($offered, fn (): SavedSignInData => $this->renewed($offered, $permit));
    }

    /**
     * The sign-in renewed now, for a service that turned the saved one down before it was due to end.
     *
     * @param  OfferedAction  $offered
     * @param  KeyPermit  $permit
     * @return SavedSignInData
     *
     * @throws ActionRefused when the service no longer renews it
     */
    public function renewedSignInOf(OfferedAction $offered, KeyPermit $permit): SavedSignInData
    {
        return $this->underLock($offered, fn (): SavedSignInData => $this->renewedNow($offered, $permit));
    }

    /**
     * The work done while no other request renews the account's sign-in.
     *
     * @param  OfferedAction  $offered
     * @param  Closure(): SavedSignInData  $work
     * @return SavedSignInData
     *
     * @throws ActionRefused
     */
    private function underLock(OfferedAction $offered, Closure $work): SavedSignInData
    {
        try {
            return $this->cache->lock("integrations.sign-in.{$offered->accountId}", self::RENEWAL_SECONDS_LIMIT)
                ->block(self::RENEWAL_SECONDS_LIMIT, $work);
        } catch (LockTimeoutException $failed) {
            throw ActionRefused::unreachable($failed);
        }
    }

    /**
     * The sign-in as it is now, renewed unless another request just did.
     *
     * @param  OfferedAction  $offered
     * @param  KeyPermit  $permit
     * @return SavedSignInData
     *
     * @throws ActionRefused
     */
    private function renewed(OfferedAction $offered, KeyPermit $permit): SavedSignInData
    {
        $account = IntegrationAccount::findById($offered->accountId)
            ->getOrThrow(ActionRefused::unavailable());

        $signIn = $this->store->open($permit->renewedFor($account), $offered->definition->host());

        if (! $signIn->hasExpired()) {
            return $signIn;
        }

        return $this->renewedNow($offered, $permit);
    }

    /**
     * The sign-in renewed with its refresh token, sealed and saved.
     *
     * @param  OfferedAction  $offered
     * @param  KeyPermit  $permit
     * @return SavedSignInData
     *
     * @throws ActionRefused
     */
    private function renewedNow(OfferedAction $offered, KeyPermit $permit): SavedSignInData
    {
        $account = IntegrationAccount::findById($offered->accountId)
            ->getOrThrow(ActionRefused::unavailable());

        $reference = $account->secret_reference->getOrThrow(ActionRefused::signedOut());
        $signIn = $this->store->open($permit->renewedFor($account), $offered->definition->host());

        $renewed = $this->remote->renew($offered->definition->destination, $signIn);
        $sealed = $this->store->seal($renewed, $permit->owner);

        $data = RenewSignInData::new($reference, $sealed);

        $this->commands->dispatch(new RenewSignInCommand($account->id, $data));

        return $renewed;
    }
}
