<?php

declare(strict_types=1);

namespace Domain\Integrations\Actions;

use App\Engine\Bus\Contracts\CommandBus;
use Domain\Integrations\Commands\RenewSignIn\RenewSignInCommand;
use Domain\Integrations\Data\RenewSignInData;
use Domain\Integrations\Data\SavedSignInData;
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
     * @return SavedSignInData
     *
     * @throws ActionRefused when the sign-in ended, or cannot be read now
     */
    public function signInOf(OfferedAction $offered): SavedSignInData
    {
        if ($offered->signInReference->isEmpty()) {
            return SavedSignInData::from(['values' => []]);
        }

        $signIn = $this->store->open($offered->signInReference->get(), $offered->signInOwner);

        if (! $signIn->hasExpired()) {
            return $signIn;
        }

        try {
            return $this->cache->lock("integrations.sign-in.{$offered->accountId}", self::RENEWAL_SECONDS_LIMIT)
                ->block(self::RENEWAL_SECONDS_LIMIT, fn (): SavedSignInData => $this->renewed($offered));
        } catch (LockTimeoutException $failed) {
            throw ActionRefused::unreachable($failed);
        }
    }

    /**
     * The sign-in as it is now, renewed unless another request just did.
     *
     * @param  OfferedAction  $offered
     * @return SavedSignInData
     *
     * @throws ActionRefused
     */
    private function renewed(OfferedAction $offered): SavedSignInData
    {
        $account = IntegrationAccount::query()
            ->whereKey($offered->accountId)
            ->option()
            ->getOrThrow(ActionRefused::unavailable());

        $reference = $account->secret_reference->getOrThrow(ActionRefused::signedOut());
        $signIn = $this->store->open($reference, $offered->signInOwner);

        if (! $signIn->hasExpired()) {
            return $signIn;
        }

        $renewed = $this->remote->renew($offered->definition->destination, $signIn);
        $sealed = $this->store->seal($renewed, $offered->signInOwner);

        $data = RenewSignInData::new($reference, $sealed);

        $this->commands->dispatch(new RenewSignInCommand($account->id, $data));

        return $renewed;
    }
}
