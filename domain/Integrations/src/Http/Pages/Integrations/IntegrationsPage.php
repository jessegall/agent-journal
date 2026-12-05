<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Pages\Integrations;

use App\Http\Layouts\ListPage\ListPageLayout;
use App\Http\Navigation\Enums\Icon;
use App\Http\Pages\Attributes\Resolver;
use App\Http\Pages\ListPage\Data\ListPageItemData;
use App\Http\Pages\ListPage\Data\PageNoticeData;
use App\Http\Pages\ListPage\ItemQuery;
use App\Projects\Data\RepositoryPageData;
use Domain\Integrations\Data\GithubConnectionData;
use Domain\Integrations\Enums\IntegrationProvider;
use Domain\Integrations\Http\Pages\Integrations\Resolvers\GithubAccountResolver;
use Domain\Integrations\Http\Pages\Integrations\Resolvers\GithubConnectionResolver;
use Domain\Integrations\Http\Pages\Integrations\Resolvers\RepositoryPageResolver;
use Domain\Integrations\Http\Requests\IntegrationsRequest;
use Illuminate\Support\Collection;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Optional;
use Spatie\LaravelData\Support\Lazy\InertiaDeferred;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The Integrations page: one row for each service an owner can connect, and the one chosen read beside the list, with
 * its connection and, for a connected GitHub, a page of its repositories.
 *
 * @extends ListPageLayout<IntegrationProvider>
 */
#[TypeScript]
final class IntegrationsPage extends ListPageLayout
{
    public const string COMPONENT = 'integrations/Index';

    public function __construct(
        #[Resolver(GithubConnectionResolver::class)]
        public readonly GithubConnectionData|Optional $github,
        #[Resolver(RepositoryPageResolver::class)]
        public readonly InertiaDeferred|RepositoryPageData|Optional $repositories,
        #[Hidden, FromContainer(IntegrationsRequest::class)]
        public readonly IntegrationsRequest $request,
        #[Hidden, FromContainer(GithubAccountResolver::class)]
        public readonly GithubAccountResolver $account,
    ) {}

    public function component(): string
    {
        return self::COMPONENT;
    }

    /**
     * @return list<string>
     */
    protected function liveProps(): array
    {
        return [
            'layout',
            'github',
        ];
    }

    protected function title(): string
    {
        return 'Integrations';
    }

    protected function query(): ItemQuery
    {
        return ItemQuery::of(IntegrationProvider::cases());
    }

    protected function itemsOf(Collection $items): array
    {
        return array_values(array_map($this->itemOf(...), $items->all()));
    }

    protected function emptyNotice(): PageNoticeData
    {
        return new PageNoticeData(Icon::Connections, 'No integrations', 'Services the journal connects to show here.');
    }

    protected function startNotice(): PageNoticeData
    {
        return new PageNoticeData(Icon::Connections, 'Integrations', 'Choose a service to connect it and see what it reads.');
    }

    protected function selectedKey(): string|null
    {
        return $this->request->provider()?->value;
    }

    protected function searchLabel(): string|null
    {
        return null;
    }

    private function itemOf(IntegrationProvider $provider): ListPageItemData
    {
        $href = route('integrations.integration', ['integration' => $provider->value], false);
        $label = $provider->label();
        $line = $this->standingOf($provider);

        $icon = Icon::Connections;

        return new ListPageItemData(key: $provider->value, label: $label, line: $line, href: $href, icon: $icon);
    }

    /**
     * Connected as the account's login, or not connected.
     */
    private function standingOf(IntegrationProvider $provider): string
    {
        return match ($provider) {
            IntegrationProvider::Github => $this->githubStanding(),
        };
    }

    private function githubStanding(): string
    {
        $account = $this->account->resolve();

        if ($account === null) {
            return 'Not connected';
        }

        return "Connected as {$account->login}";
    }
}
