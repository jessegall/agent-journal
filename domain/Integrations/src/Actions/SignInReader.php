<?php

declare(strict_types=1);

namespace Domain\Integrations\Actions;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Options\Some;
use Domain\Integrations\Commands\ClaimSignInRenewal\ClaimSignInRenewalCommand;
use Domain\Integrations\Commands\ReleaseSignInRenewal\ReleaseSignInRenewalCommand;
use Domain\Integrations\Commands\RenewSignIn\RenewSignInCommand;
use Domain\Integrations\Data\RenewSignInData;
use Domain\Integrations\Data\SavedSignInData;
use Domain\Integrations\Dto\KeyPermit;
use Domain\Integrations\Exceptions\ActionRefused;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\RemoteMcp\RemoteSignIn;
use Domain\Integrations\Support\SignInSeal;
use SensitiveParameter;
use Throwable;

/**
 * Opens what an action signs in with, and renews it first when the service gave it for a while only and that while is
 * over.
 */
final readonly class SignInReader
{
    public function __construct(
        private SignInSeal $store,
        private RemoteSignIn $remote,
        private CommandBus $commands,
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

        return $this->renewedSignInOf($offered, $permit);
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
        $account = IntegrationAccount::findById($offered->accountId)
            ->getOrThrow(ActionRefused::unavailable());

        $reference = $account->secret_reference->getOrThrow(ActionRefused::signedOut());
        $signIn = $this->store->open($permit->renewedFor($account), $offered->definition->host());
        $isRenewedSince = ! $permit->reference->isSameAs(new Some($reference));

        if ($isRenewedSince && ! $signIn->hasExpired()) {
            return $signIn;
        }

        $claim = new ClaimSignInRenewalCommand($account->id, $reference);

        throw_unless($this->commands->dispatch($claim), ActionRefused::renewing());

        try {
            return $this->renewedNow($offered, $permit, $reference, $signIn);
        } catch (Throwable $failed) {
            $this->commands->dispatch(new ReleaseSignInRenewalCommand($account->id, $reference));

            throw $failed;
        }
    }

    /**
     * The sign-in renewed with its refresh token, sealed and saved.
     *
     * @param  OfferedAction  $offered
     * @param  KeyPermit  $permit
     * @param  string  $reference  where the sign-in it is renewed from is sealed
     * @param  SavedSignInData  $signIn
     * @return SavedSignInData
     *
     * @throws ActionRefused
     */
    private function renewedNow(
        OfferedAction $offered,
        KeyPermit $permit,
        string $reference,
        #[SensitiveParameter] SavedSignInData $signIn,
    ): SavedSignInData {
        $renewed = $this->remote->renew($offered->definition->destination, $signIn);
        $sealed = $this->store->seal($renewed, $permit->owner);

        $data = RenewSignInData::new($reference, $sealed);

        $this->commands->dispatch(new RenewSignInCommand($offered->accountId, $data));

        return $renewed;
    }
}
