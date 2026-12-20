<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Resolvers;

use App\Http\Pages\Contracts\PageResolver;
use Domain\Integrations\Data\IntegrationChangeDecisionData;
use Domain\Integrations\Http\Requests\IntegrationChangeRequest;
use Override;

/**
 * Reads the change the address names as its viewer may decide it.
 *
 * @implements PageResolver<IntegrationChangeDecisionData>
 */
final readonly class IntegrationChangeResolver implements PageResolver
{
    public function __construct(private IntegrationChangeRequest $request) {}

    /**
     * What is sent, what was answered and the buttons.
     */
    #[Override]
    public function resolve(): IntegrationChangeDecisionData
    {
        return IntegrationChangeDecisionData::from($this->request->record());
    }
}
