<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Requests;

use Domain\Integrations\Models\IntegrationProposal;
use Illuminate\Container\Attributes\Scoped;
use Override;

/**
 * The request of a page or an action about one proposed integration.
 */
#[Scoped]
final class IntegrationProposalRequest extends IntegrationRequest
{
    /**
     * The proposal the address names; not found when it does not exist.
     */
    #[Override]
    public function record(): IntegrationProposal
    {
        return once(fn (): IntegrationProposal => IntegrationProposal::query()->findOrFail($this->recordId()));
    }

    /**
     * The route value that holds the proposal's id.
     */
    #[Override]
    protected function routeParameter(): string
    {
        return 'proposal';
    }
}
