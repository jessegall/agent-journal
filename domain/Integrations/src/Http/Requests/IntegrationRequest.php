<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Requests;

use App\Http\Requests\RecordRequest;
use Domain\Integrations\Models\IntegrationAccount;
use Override;

/**
 * The request of a page about one integration account.
 */
final class IntegrationRequest extends RecordRequest
{
    /**
     * The account the address names; not found when it does not exist.
     */
    #[Override]
    public function record(): IntegrationAccount
    {
        return IntegrationAccount::query()->findOrFail($this->recordId());
    }

    /**
     * The route value that holds the integration's id.
     */
    #[Override]
    protected function routeParameter(): string
    {
        return 'integration';
    }
}
