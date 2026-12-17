<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Resolvers;

use App\Engine\Actors\Contracts\ActorNameReader;
use App\Http\Pages\Contracts\PageResolver;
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

        $values = [
            'provider' => $service->key,
            'approval' => $service->readsHash(),
        ];

        $recipient = __('integrations.token.for_you');

        foreach ($this->request->target() as $account) {
            $this->assertWaiting($account);

            $values['integration'] = $account->id;

            $recipient = __('integrations.token.for', ['name' => $this->names->nameOf($account->actor_id)]);
        }

        $expiry = now()->addMinutes(self::SIGNED_MINUTES);
        $line = __('integrations.token.line', ['name' => $service->name, 'host' => $service->host]);
        $storeHref = $this->urls->temporarySignedRoute('integrations.token.store', $expiry, $values);

        return IntegrationTokenFormData::of(
            $service,
            $line,
            $recipient,
            __('integrations.token.label'),
            __('integrations.token.hint', ['name' => $service->name]),
            __('integrations.token.submit'),
            $storeHref,
        );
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
