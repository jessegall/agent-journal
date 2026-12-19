<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Resolvers;

use App\Engine\Actors\Contracts\ActorNameReader;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Http\Pages\Contracts\PageResolver;
use Domain\Integrations\Data\IntegrationManifestData;
use Domain\Integrations\Data\IntegrationTokenFormData;
use Domain\Integrations\Enums\IntegrationReadiness;
use Domain\Integrations\Http\Requests\IntegrationTokenRequest;
use Domain\Integrations\Models\IntegrationAccount;
use Illuminate\Contracts\Routing\UrlGenerator;
use Override;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Reads what connecting a service with a token lets the journal do, and signs the address that connects it.
 *
 * @implements PageResolver<IntegrationTokenFormData>
 */
final readonly class IntegrationTokenResolver implements PageResolver
{
    /**
     * The minutes the signed address of a token form stays valid.
     */
    private const int SIGNED_MINUTES = 10;

    public function __construct(
        private IntegrationTokenRequest $request,
        private UrlGenerator $urls,
        private ActorNameReader $names,
    ) {}

    /**
     * The service's form, for a new account or for the account that waits; not found for an account that no longer
     * waits.
     */
    #[Override]
    public function resolve(): IntegrationTokenFormData
    {
        $service = $this->request->service();
        $account = $this->request->target();

        $account->forAll($this->assertWaiting(...));

        $recipient = $account->map($this->recipientLineOf(...))->getOrElse(__('integrations.token.for_you'));

        return IntegrationTokenFormData::of(
            $service,
            __('integrations.token.line', [
                'name' => $service->name,
                'host' => $service->host,
            ]),
            $recipient,
            __('integrations.token.label'),
            __('integrations.token.hint', ['name' => $service->name]),
            __('integrations.token.submit'),
            $this->storeAddressOf($service, $account),
        );
    }

    /**
     * The line that says who the account is for.
     */
    private function recipientLineOf(IntegrationAccount $account): string
    {
        return __('integrations.token.for', ['name' => $this->names->nameOf($account->actor_id)]);
    }

    /**
     * The signed address the form posts to, for the waiting account when there is one.
     *
     * @param  IntegrationManifestData  $service
     * @param  Option<IntegrationAccount>  $account
     * @return string
     */
    private function storeAddressOf(IntegrationManifestData $service, Option $account = new None()): string
    {
        $values = [
            'provider' => $service->key,
            'approval' => $service->readsHash(),
        ];

        foreach ($account as $waiting) {
            $values['integration'] = $waiting->id;
        }

        $expiry = now()->addMinutes(self::SIGNED_MINUTES);

        return $this->urls->temporarySignedRoute('integrations.token.store', $expiry, $values);
    }

    /**
     * Refuses an account that no longer waits for its token as not found.
     */
    private function assertWaiting(IntegrationAccount $account): void
    {
        if ($account->readiness()->isNot(IntegrationReadiness::Waiting)) {
            throw new NotFoundHttpException();
        }
    }
}
