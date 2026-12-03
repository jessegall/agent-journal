<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Pages\Integrations;

use App\Actors\Contracts\CurrentActor;
use App\Http\Navigation\Enums\Icon;
use App\Http\Pages\ListPage\Data\ListPageRowData;
use App\Http\Pages\ListPage\Data\PageNoticeData;
use App\Http\Pages\ListPage\ItemQuery;
use App\Http\Pages\ListPage\ListPage;
use App\Projects\Data\RepositoryPageData;
use Domain\Integrations\Data\GithubConnectionData;
use Domain\Integrations\Enums\IntegrationProvider;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Support\GithubRepositories;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Lazy;
use Spatie\LaravelData\Optional;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The Integrations page: one row for each service an owner can connect, and the one chosen read beside the list, with
 * its connection and, for a connected GitHub, a page of its repositories.
 *
 * @extends ListPage<IntegrationProvider>
 */
#[TypeScript]
final class IntegrationsPage extends ListPage
{
    /**
     * The connected GitHub account, while GitHub is the integration chosen and connected.
     */
    #[Computed]
    public GithubConnectionData|Optional $github {
        get => $this->githubConnection();
    }

    /**
     * A page of the repositories the connected account can read, sent after the page shows, while GitHub is chosen and
     * connected.
     */
    #[Computed]
    public Lazy|RepositoryPageData|Optional $repositories {
        get => $this->repositoryPage();
    }

    public function __construct(
        #[Hidden, FromContainer(CurrentActor::class)]
        public readonly CurrentActor $actors,
        #[Hidden, FromContainer(Request::class)]
        public readonly Request $request,
        #[Hidden, FromContainer(GithubRepositories::class)]
        public readonly GithubRepositories $repositoryReads,
    ) {}

    protected function title(): string
    {
        return 'Integrations';
    }

    protected function query(): ItemQuery
    {
        return ItemQuery::of(IntegrationProvider::cases());
    }

    protected function rowsOf(Collection $items): array
    {
        return array_values(array_map($this->rowOf(...), $items->all()));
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
        return $this->chosenProvider()?->value;
    }

    protected function searchLabel(): string|null
    {
        return null;
    }

    private function rowOf(IntegrationProvider $provider): ListPageRowData
    {
        $href = route('integrations.integration', ['integration' => $provider->value], false);
        $label = $provider->label();
        $line = $this->standingOf($provider);

        $icon = Icon::Connections;

        return new ListPageRowData(key: $provider->value, label: $label, line: $line, href: $href, icon: $icon);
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
        $account = IntegrationAccount::findGithubOf($this->actors->actor());

        if ($account === null) {
            return 'Not connected';
        }

        return "Connected as {$account->login}";
    }

    private function chosenProvider(): IntegrationProvider|null
    {
        $chosen = $this->request->route('integration');

        if (! is_string($chosen)) {
            return null;
        }

        return IntegrationProvider::tryFrom($chosen);
    }

    /**
     * The owner's connected GitHub account, while GitHub is the integration chosen; none otherwise.
     */
    private function chosenGithubAccount(): IntegrationAccount|null
    {
        if ($this->chosenProvider() !== IntegrationProvider::Github) {
            return null;
        }

        return IntegrationAccount::findGithubOf($this->actors->actor());
    }

    private function repositoryPage(): Lazy|Optional
    {
        if ($this->chosenGithubAccount() === null) {
            return Optional::create();
        }

        return Lazy::inertiaDeferred(fn () => $this->readRepositories());
    }

    private function readRepositories(): RepositoryPageData
    {
        $page = max(1, $this->request->integer('page', 1));
        $words = trim($this->request->string('q')->toString());

        return $this->repositoryReads->page($this->actors->actor(), $page, $words);
    }

    private function githubConnection(): GithubConnectionData|Optional
    {
        $account = $this->chosenGithubAccount();

        if ($account === null) {
            return Optional::create();
        }

        return GithubConnectionData::fromIntegrationAccount($account);
    }
}
