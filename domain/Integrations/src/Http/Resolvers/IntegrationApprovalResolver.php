<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Resolvers;

use App\Http\Pages\Contracts\PageResolver;
use Domain\Integrations\Data\IntegrationTokenFormData;
use Domain\Integrations\Enums\IntegrationReadiness;
use Domain\Integrations\Http\Requests\IntegrationRequest;
use Domain\Integrations\Models\IntegrationAccount;
use Illuminate\Contracts\Routing\UrlGenerator;
use Override;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Reads what the account's service would let the journal read, and signs the address that approves it.
 *
 * @implements PageResolver<IntegrationTokenFormData>
 */
final readonly class IntegrationApprovalResolver implements PageResolver
{
    /**
     * The minutes the signed address of an approval stays valid.
     */
    private const int SIGNED_MINUTES = 10;

    public function __construct(
        private IntegrationRequest $request,
        private UrlGenerator $urls,
    ) {}

    /**
     * The approval of the account the address names; not found unless its reads wait for approval.
     */
    #[Override]
    public function resolve(): IntegrationTokenFormData
    {
        $account = $this->request->record();

        if ($account->readiness()->isNot(IntegrationReadiness::ApprovalNeeded)) {
            throw new NotFoundHttpException();
        }

        $service = $account->service();

        $values = [
            'integration' => $account->id,
            'approval' => $service->readsHash(),
            'previous' => $account->reads_hash->getOrElse(IntegrationAccount::NO_READS),
        ];

        $expiry = now()->addMinutes(self::SIGNED_MINUTES);
        $login = $account->login->getOrElse('');

        $line = __('integrations.approve.line', [
            'name' => $service->name,
            'login' => $login,
            'host' => $service->host,
        ]);

        $storeHref = $this->urls->temporarySignedRoute('integrations.approve.store', $expiry, $values);

        return IntegrationTokenFormData::of(
            $service,
            $line,
            __('integrations.approve.git_line'),
            __('integrations.approve.token_label'),
            __('integrations.approve.token_hint', ['login' => $login]),
            __('integrations.approve.submit'),
            $storeHref,
        );
    }
}
