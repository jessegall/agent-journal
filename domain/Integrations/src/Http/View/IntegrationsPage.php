<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\View;

use App\Actors\Contracts\CurrentActor;
use Domain\Integrations\Data\GithubConnectionData;
use Domain\Integrations\Data\RepositoryPageData;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Support\GithubRepositories;
use Illuminate\Http\Request;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Lazy;
use Spatie\LaravelData\Optional;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The Integrations page: the owner's connected GitHub account and the repositories it can read, or the way to
 * connect it.
 */
#[TypeScript]
final class IntegrationsPage extends Data
{
    #[Computed]
    public GithubConnectionData|Optional $github {
        get => $this->githubConnection();
    }

    /**
     * A page of the repositories the connected account can read, sent after the page shows, while one is connected.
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

    private function repositoryPage(): Lazy|Optional
    {
        if (IntegrationAccount::githubOf($this->actors->actor()) === null) {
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
        $account = IntegrationAccount::githubOf($this->actors->actor());

        if ($account === null) {
            return Optional::create();
        }

        return GithubConnectionData::fromIntegrationAccount($account);
    }
}
