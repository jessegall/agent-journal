<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Pages\Integrations\Resolvers;

use App\Actors\Contracts\CurrentActor;
use App\Http\Pages\Resolver;
use App\Projects\Data\RepositoryPageData;
use Domain\Integrations\Enums\IntegrationProvider;
use Domain\Integrations\Http\Requests\IntegrationsRequest;
use Domain\Integrations\Support\GithubRepositories;
use Spatie\LaravelData\Lazy;
use Spatie\LaravelData\Optional;

/**
 * @extends Resolver<Lazy|Optional>
 */
final class GithubRepositoriesResolver extends Resolver
{
    public function __construct(
        private readonly IntegrationsRequest $request,
        private readonly GithubAccountResolver $account,
        private readonly CurrentActor $actors,
        private readonly GithubRepositories $repositories,
    ) {}

    public function resolve(): Lazy|Optional
    {
        if ($this->request->provider() !== IntegrationProvider::Github || $this->account->resolve() === null) {
            return Optional::create();
        }

        return Lazy::inertiaDeferred($this->read(...));
    }

    private function read(): RepositoryPageData
    {
        $actor = $this->actors->actor();

        return $this->repositories->page($actor, $this->request->pageNumber(), $this->request->searchWords());
    }
}
