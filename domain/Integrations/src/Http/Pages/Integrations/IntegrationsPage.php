<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Pages\Integrations;

use App\Deprecated\Http\Attributes\DataResolver;
use App\Deprecated\Http\Dtos\ListSubject;
use App\Deprecated\Http\Enums\PageData;
use App\Deprecated\Http\Layouts\ListPage\ListPageLayout;
use App\Deprecated\Http\ListPage\ItemQuery;
use App\Engine\Pages\Enums\Icon;
use App\Deprecated\Http\Pages\ListPage\Data\ListPageItemData;
use App\Deprecated\Http\Pages\ListPage\Data\PageNoticeData;
use App\Deprecated\Projects\Data\RepositoryPageData;
use Domain\Integrations\Data\GithubConnectionData;
use Domain\Integrations\Enums\IntegrationProvider;
use Domain\Integrations\Http\Pages\Integrations\Resolvers\GithubAccountDataResolver;
use Domain\Integrations\Http\Pages\Integrations\Resolvers\GithubDataResolver;
use Domain\Integrations\Http\Pages\Integrations\Resolvers\RepositoriesDataResolver;
use Domain\Integrations\Http\Requests\IntegrationsRequest;
use Illuminate\Support\Collection;
use Inertia\DeferProp;
use Inertia\LiveProp;
use Inertia\ScrollProp;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The Integrations page: one row for each service an owner can connect, and the one chosen read beside the list, with
 * its connection and, for a connected GitHub, a page of its repositories.
 *
 * @extends ListPageLayout<IntegrationProvider>
 *
 * @deprecated
 */
#[TypeScript]
final class IntegrationsPage extends ListPageLayout
{
    public const string COMPONENT = 'integrations/Index';

    /**
     * @param  DeferProp|ScrollProp<RepositoryPageData>|RepositoryPageData  $repositories
     */
    public function __construct(
        #[DataResolver(GithubDataResolver::class, invalidatedBy: [PageData::Integrations])]
        public readonly LiveProp|GithubConnectionData|null $github,
        #[DataResolver(RepositoriesDataResolver::class, deferGroup: 'repositories')]
        public readonly DeferProp|ScrollProp|RepositoryPageData $repositories,
        #[Hidden, FromContainer(IntegrationsRequest::class)]
        public readonly IntegrationsRequest $request,
        #[Hidden, FromContainer(GithubAccountDataResolver::class)]
        public readonly GithubAccountDataResolver $account,
    ) {}

    public function component(): string
    {
        return self::COMPONENT;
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

    protected function listSubjects(): array
    {
        return [ListSubject::of(PageData::Integrations)];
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
