<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Pages\Setups;

use App\Http\Attributes\DataResolver;
use App\Http\Layouts\Setups\SetupStepPageLayout;
use App\Http\Screens\Attributes\Route;
use Domain\Integrations\Data\GithubRepositoryData;
use Domain\Integrations\Http\Resolvers\GithubRepositoriesResolver;
use Domain\Integrations\Http\Resolvers\SetupGithubAccountResolver;
use Inertia\DeferProp;
use Override;
use PhpOption\Option;
use PhpOption\Some;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The setup's step that chooses the GitHub repository to work on: the repositories the account reads, searched by
 * name, each showing what it would clone.
 */
#[TypeScript]
#[Route('/setup/github/repositories', 'setup.connect.github.repositories')]
final class GithubRepositoriesSetupPage extends SetupStepPageLayout
{
    #[Hidden, FromContainer(SetupGithubAccountResolver::class)]
    public SetupGithubAccountResolver $setup;

    #[Computed]
    public string $searchLabel {
        get => __('integrations.pages.setups.github_repositories.search_label');
    }

    #[Computed]
    public string $loadingText {
        get => __('integrations.pages.setups.github_repositories.loading_text');
    }

    #[Computed]
    public string $noMatchText {
        get => __('integrations.pages.setups.github_repositories.no_match_text');
    }

    #[Computed]
    public string $tryAgainLabel {
        get => __('integrations.pages.setups.github_repositories.try_again_label');
    }

    /**
     * The repositories the account reads, read after the page shows, or why GitHub did not list them.
     *
     * @var DeferProp|array{repositories: list<GithubRepositoryData>, failure: string|null}
     */
    #[DataResolver(GithubRepositoriesResolver::class)]
    public DeferProp|array $listing;

    /**
     * Where a chosen repository shows what it would clone.
     */
    #[Computed]
    public string $previewHref {
        get => route('setup.connect.github.repositories.preview');
    }

    #[Override]
    public function component(): string
    {
        return 'setups/GithubRepositories';
    }

    #[Override]
    protected function title(): string
    {
        return __('integrations.pages.setups.github_repositories.title');
    }

    #[Override]
    protected function line(): string
    {
        $login = $this->setup->account()->login->getOrElse('');

        return __('integrations.pages.setups.github_repositories.line', ['login' => $login]);
    }

    #[Override]
    protected function back(): Option
    {
        return new Some(route('setup.connect.github'));
    }
}
