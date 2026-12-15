<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Pages\AddProject;

use App\Http\Attributes\DataResolver;
use App\Http\Screens\Attributes\Route;
use Domain\Integrations\Data\GithubRepositoryData;
use Domain\Integrations\Data\RepositoryPickerData;
use Domain\Integrations\Http\Resolvers\GithubRepositoriesResolver;
use Domain\Integrations\Http\Resolvers\SetupGithubAccountResolver;
use Domain\Projects\Http\Layouts\AddProjectStepPageLayout;
use Inertia\DeferProp;
use Override;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Lazy;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The add project dialog's repository picker, as the setup's: the repositories the account reads, searched by name;
 * choosing one shows what it would clone.
 */
#[TypeScript]
#[Route('/projects/add/github/repositories', 'projects.add.github.repositories')]
final class AddGithubRepositoriesPage extends AddProjectStepPageLayout
{
    #[Hidden, FromContainer(SetupGithubAccountResolver::class)]
    public SetupGithubAccountResolver $setup;

    /**
     * The texts of the search and the list.
     */
    #[Computed]
    public ClosureLazy|RepositoryPickerData $picker {
        get => Lazy::closure(static fn (): RepositoryPickerData => RepositoryPickerData::from([]));
    }

    /**
     * The repositories the account reads, read after the page shows, or why GitHub did not list them.
     *
     * @var DeferProp|array{repositories: list<GithubRepositoryData>, failure: string|null}
     */
    #[DataResolver(GithubRepositoriesResolver::class)]
    public DeferProp|array $listing;

    /**
     * Where choosing a repository shows what it would clone.
     */
    #[Computed]
    public string $previewHref {
        get => route('projects.add.github.preview');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function stepComponentPath(): string
    {
        return 'components/setups/GithubRepositoriesStep';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function stepTitle(): string
    {
        return RepositoryPickerData::title();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function stepLine(): string
    {
        return RepositoryPickerData::lineOf($this->setup->account());
    }

    /**
     * The way back is the choice of how to connect to GitHub.
     */
    #[Override]
    protected function stepBack(): string
    {
        return route('projects.add.github');
    }
}
