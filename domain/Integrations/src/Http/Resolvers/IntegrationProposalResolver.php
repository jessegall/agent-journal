<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Resolvers;

use App\Http\Pages\Contracts\PageResolver;
use Domain\Integrations\Data\IntegrationProposalDecisionData;
use Domain\Integrations\Http\Requests\IntegrationProposalRequest;
use Override;

/**
 * Reads the proposal the address names as its viewer may decide it.
 *
 * @implements PageResolver<IntegrationProposalDecisionData>
 */
final readonly class IntegrationProposalResolver implements PageResolver
{
    public function __construct(private IntegrationProposalRequest $request) {}

    /**
     * What is proposed and the buttons.
     */
    #[Override]
    public function resolve(): IntegrationProposalDecisionData
    {
        return IntegrationProposalDecisionData::from($this->request->record());
    }
}
