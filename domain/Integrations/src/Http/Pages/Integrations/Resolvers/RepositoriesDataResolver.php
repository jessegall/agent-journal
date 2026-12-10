<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Pages\Integrations\Resolvers;

use App\Deprecated\Actors\Contracts\CurrentActor;
use App\Deprecated\Http\Contracts\ScrollPageResolver;
use App\Deprecated\Http\Pages\PageDataResolver;
use App\Deprecated\Projects\Data\RepositoryPageData;
use Domain\Integrations\Enums\IntegrationProvider;
use Domain\Integrations\Http\Requests\IntegrationsRequest;
use Domain\Integrations\Support\GithubRepositoryClient;
use Illuminate\Container\Attributes\Scoped;
use Inertia\ScrollMetadata;

/**
 * One page of the repositories the connected GitHub account reads, narrowed to the words searched for; each further
 * page is the next one GitHub gives. With no connected GitHub the list is empty.
 *
 * @extends PageDataResolver<RepositoryPageData>
 *
 * @implements ScrollPageResolver<RepositoryPageData>
 */
#[Scoped]
final class RepositoriesDataResolver extends PageDataResolver implements ScrollPageResolver
{
    public function __construct(
        private readonly IntegrationsRequest $request,
        private readonly GithubAccountDataResolver $account,
        private readonly CurrentActor $actors,
        private readonly GithubRepositoryClient $repositories,
    ) {}

    protected function resolveValue(): RepositoryPageData
    {
        $page = $this->request->pageNumber();
        $words = $this->request->searchWords();

        if ($this->hasNoGithubAccount()) {
            return RepositoryPageData::none($page, $words);
        }

        return $this->repositories->page($this->actors->actor(), $page, $words);
    }

    public static function itemsField(): string
    {
        return 'repositories';
    }

    public function pagesAround(mixed $page): ScrollMetadata
    {
        $next = $page->nextPage;
        $previous = $page->page > 1 ? $page->page - 1 : null;

        return new ScrollMetadata(IntegrationsRequest::PAGE, $previous, $next, $page->page);
    }

    private function hasNoGithubAccount(): bool
    {
        return $this->request->provider() !== IntegrationProvider::Github || $this->account->resolve() === null;
    }
}
