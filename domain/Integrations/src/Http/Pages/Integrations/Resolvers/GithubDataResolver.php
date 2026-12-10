<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Pages\Integrations\Resolvers;

use App\Deprecated\Http\Pages\PageDataResolver;
use Domain\Integrations\Data\GithubConnectionData;
use Domain\Integrations\Enums\IntegrationProvider;
use Domain\Integrations\Http\Requests\IntegrationsRequest;
use Illuminate\Container\Attributes\Scoped;

/**
 * @extends PageDataResolver<GithubConnectionData|null>
 */
#[Scoped]
final class GithubDataResolver extends PageDataResolver
{
    public function __construct(
        private readonly IntegrationsRequest $request,
        private readonly GithubAccountDataResolver $account,
    ) {}

    protected function resolveValue(): GithubConnectionData|null
    {
        if ($this->request->provider() !== IntegrationProvider::Github) {
            return null;
        }

        $account = $this->account->resolve();

        if ($account === null) {
            return null;
        }

        return GithubConnectionData::fromIntegrationAccount($account);
    }
}
