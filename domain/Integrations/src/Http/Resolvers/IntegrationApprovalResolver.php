<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Resolvers;

use App\Http\Data\ReaderLineData;
use App\Http\Pages\Contracts\PageResolver;
use Domain\Integrations\Data\IntegrationApprovalData;
use Domain\Integrations\Data\IntegrationToolData;
use Domain\Integrations\Enums\IntegrationReadiness;
use Domain\Integrations\Http\Requests\IntegrationRequest;
use Domain\Integrations\Models\IntegrationAccount;
use Illuminate\Contracts\Routing\UrlGenerator;
use Override;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Reads what the account's service would let the journal read, and signs the address that approves it.
 *
 * @implements PageResolver<IntegrationApprovalData>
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
    public function resolve(): IntegrationApprovalData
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

        return IntegrationApprovalData::from([
            'line' => __('integrations.approve.line', ['name' => $service->name, 'login' => $login, 'host' => $service->host]),
            'reads' => array_map(self::lineOf(...), $service->tools),
            'gitLine' => __('integrations.approve.git_line'),
            'tokenLabel' => __('integrations.approve.token_label'),
            'tokenHint' => __('integrations.approve.token_hint', ['login' => $login]),
            'submit' => __('integrations.approve.submit'),
            'cancel' => __('integrations.approve.cancel'),
            'storeHref' => $this->urls->temporarySignedRoute('integrations.approve.store', $expiry, $values),
        ]);
    }

    /**
     * One read with what it is for.
     */
    private static function lineOf(IntegrationToolData $tool): ReaderLineData
    {
        return ReaderLineData::withLineUnder($tool->label(), $tool->purpose);
    }
}
