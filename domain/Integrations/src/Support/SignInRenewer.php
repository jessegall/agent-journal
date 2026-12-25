<?php

declare(strict_types=1);

namespace Domain\Integrations\Support;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Secrets\Contracts\SecretStorage;
use Domain\Integrations\Actions\ActionRequestBuilder;
use Domain\Integrations\Actions\ActionSender;
use Domain\Integrations\Commands\RenewSignIn\RenewSignInCommand;
use Domain\Integrations\Data\RenewSignInData;
use Domain\Integrations\Data\SavedSignInData;
use Domain\Integrations\Enums\IntegrationSource;
use Domain\Integrations\Exceptions\ActionRefused;
use Domain\Integrations\Exceptions\RemoteMcpRefused;
use Domain\Integrations\Exceptions\ServiceDraftRefused;
use Domain\Integrations\Models\DescribedService;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\RemoteMcp\RemoteToolReader;
use SensitiveParameter;

/**
 * Signs an integration in again with a new key, once its service took that key.
 */
final readonly class SignInRenewer
{
    public function __construct(
        private SignInSeal $signIns,
        private SecretStorage $secrets,
        private LinkedKeyReader $keys,
        private RemoteToolReader $tools,
        private ActionRequestBuilder $requests,
        private ActionSender $sender,
        private CommandBus $commands,
        private UserAccess $access,
        private CurrentActor $current,
    ) {}

    /**
     * Tries the sign-in and gives it to the integration; refused when the service turns it down.
     *
     * @param  DescribedService  $service
     * @param  SavedSignInData  $signIn
     *
     * @throws ServiceDraftRefused
     */
    public function renew(DescribedService $service, #[SensitiveParameter] SavedSignInData $signIn): void
    {
        $account = $service->account;
        $reference = $this->signIns->seal($signIn, $account->secretOwner());

        try {
            $this->assertTaken($service, $signIn, $reference);
        } catch (ServiceDraftRefused $refused) {
            $this->secrets->erase($reference);

            throw $refused;
        }

        $this->save($account, $signIn, $reference);
    }

    /**
     * Gives the integration a sign-in its service just gave out itself.
     */
    public function keep(IntegrationAccount $account, #[SensitiveParameter] SavedSignInData $signIn): void
    {
        $this->save($account, $signIn, $this->signIns->seal($signIn, $account->secretOwner()));
    }

    /**
     * Puts the sealed sign-in in the place of the one the integration had.
     */
    private function save(
        IntegrationAccount $account,
        #[SensitiveParameter] SavedSignInData $signIn,
        string $reference,
    ): void {
        $previous = $account->secret_reference->getOrThrow(ServiceDraftRefused::signInMissing());

        $data = RenewSignInData::new($previous, $reference, $signIn->keyToken());

        $this->commands->dispatch(new RenewSignInCommand($account->id, $data));
    }

    /**
     * Refuses a sign-in the service turns down: it reads the tools of an MCP server, or does an action that only reads
     * and takes nothing. A service without such an action, or one that does not answer now, is not tried.
     *
     * @param  DescribedService  $service
     * @param  SavedSignInData  $signIn
     * @param  string  $reference
     *
     * @throws ServiceDraftRefused
     */
    private function assertTaken(
        DescribedService $service,
        #[SensitiveParameter] SavedSignInData $signIn,
        string $reference,
    ): void {
        $definition = $service->definition;

        try {
            if ($definition->source->is(IntegrationSource::Mcp)) {
                $filled = $this->keys->filledIn($signIn);

                $this->tools->read($definition->destination, $definition->signIn, $filled);

                return;
            }

            foreach ($service->offerToTry() as $offer) {
                $permit = $this->access->permitToTry($this->current->actor(), $service->account, $reference);
                $request = $this->requests->build($offer->action, []);

                $this->sender->send($offer, $permit, $request, static fn (): bool => true);
            }
        } catch (ActionRefused|RemoteMcpRefused $refused) {
            throw_if($refused->isSignedOut(), ServiceDraftRefused::signInRefused($definition->host(), $refused));
        }
    }
}
