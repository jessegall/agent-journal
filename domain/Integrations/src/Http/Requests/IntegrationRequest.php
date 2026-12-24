<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Requests;

use App\Http\Requests\RecordRequest;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Models\IntegrationChange;
use Domain\Integrations\Models\IntegrationProposal;
use Illuminate\Container\Attributes\Scoped;
use Override;

/**
 * The request of a page about one integration account.
 */
#[Scoped]
class IntegrationRequest extends RecordRequest
{
    /**
     * The account the address names, read once for the visit; not found when it does not exist.
     */
    #[Override]
    public function record(): IntegrationAccount|IntegrationChange|IntegrationProposal
    {
        return $this->account();
    }

    /**
     * The integration account the address names, read once for the visit.
     */
    public function account(): IntegrationAccount
    {
        return once(fn (): IntegrationAccount => IntegrationAccount::query()->findOrFail($this->recordId()));
    }

    /**
     * The key of the list the address names.
     */
    public function listKey(): string
    {
        return (string) $this->route('tool');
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
