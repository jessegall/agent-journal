<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Pages\Integrations\Resolvers;

use App\Http\Pages\Resolver;
use Domain\Integrations\Data\GithubConnectionData;
use Domain\Integrations\Enums\IntegrationProvider;
use Domain\Integrations\Http\Requests\IntegrationsRequest;
use Spatie\LaravelData\Optional;

/**
 * @extends Resolver<GithubConnectionData|Optional>
 */
final class GithubConnectionResolver extends Resolver
{
    public function __construct(
        private readonly IntegrationsRequest $request,
        private readonly GithubAccountResolver $account,
    ) {}

    public function resolve(): GithubConnectionData|Optional
    {
        if ($this->request->provider() !== IntegrationProvider::Github) {
            return Optional::create();
        }

        $account = $this->account->resolve();

        if ($account === null) {
            return Optional::create();
        }

        return GithubConnectionData::fromIntegrationAccount($account);
    }
}
