<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Pages\Integrations\Resolvers;

use App\Http\Pages\Resolver;
use Domain\Integrations\Data\GithubConnectionData;
use Domain\Integrations\Enums\IntegrationProvider;
use Domain\Integrations\Http\Requests\IntegrationsRequest;

/**
 * @extends Resolver<GithubConnectionData|null>
 */
final class GithubResolver extends Resolver
{
    public function __construct(
        private readonly IntegrationsRequest $request,
        private readonly GithubAccountResolver $account,
    ) {}

    public function resolve(): GithubConnectionData|null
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
