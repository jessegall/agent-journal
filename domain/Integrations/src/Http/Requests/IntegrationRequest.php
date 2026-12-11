<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Requests;

use App\Http\Requests\RecordRequest;
use Domain\Integrations\IntegrationsStore;
use Domain\Integrations\Models\IntegrationAccount;

/**
 * The request of a page about one integration account.
 */
final class IntegrationRequest extends RecordRequest
{
    /**
     * The account the address names; not found when it does not exist.
     */
    public function record(): IntegrationAccount
    {
        return $this->makeStore(IntegrationsStore::class)->findOrFail($this->recordId());
    }

    /**
     * The route value that holds the integration's id.
     */
    protected function routeParameter(): string
    {
        return 'integration';
    }
}
