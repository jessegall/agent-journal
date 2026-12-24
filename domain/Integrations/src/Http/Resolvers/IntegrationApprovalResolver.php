<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Resolvers;

use App\Http\Pages\Contracts\PageResolver;
use App\Http\Requests\DialogRequest;
use Domain\Integrations\Data\IntegrationManifestData;
use Domain\Integrations\Data\IntegrationTokenFormData;
use Domain\Integrations\Enums\IntegrationReadiness;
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
        private DialogRequest $request,
        private UrlGenerator $urls,
    ) {}

    /**
     * The approval of the account the address names, or the new token of one whose reads are approved; not found for an
     * account that takes no token now.
     */
    #[Override]
    public function resolve(): IntegrationTokenFormData
    {
        $account = IntegrationAccount::query()->findOrFail($this->request->recordId());

        if (! $account->takesNewToken()) {
            throw new NotFoundHttpException();
        }

        $service = $account->service();
        $login = $account->connectedLogin();

        $texts = $account->readiness()->is(IntegrationReadiness::Ready) ? 'new_token' : 'approve';

        $line = __("integrations.{$texts}.line", [
            'name' => $service->name,
            'login' => $login,
            'host' => $service->host,
        ]);

        return IntegrationTokenFormData::of(
            $service,
            $line,
            __('integrations.approve.git_line'),
            __('integrations.approve.token_label'),
            __('integrations.approve.token_hint', ['login' => $login]),
            __("integrations.{$texts}.submit"),
            $this->storeAddressOf($account, $service),
        );
    }

    /**
     * The signed address the form posts to, for the reads the service declares now.
     */
    private function storeAddressOf(IntegrationAccount $account, IntegrationManifestData $service): string
    {
        $values = [
            'integration' => $account->id,
            'approval' => $service->readsHash(),
        ];

        foreach ($account->reads_hash as $previous) {
            $values['previous'] = $previous;
        }

        $expiry = now()->addMinutes(self::SIGNED_MINUTES);

        return $this->urls->temporarySignedRoute('integrations.approve.store', $expiry, $values);
    }
}
