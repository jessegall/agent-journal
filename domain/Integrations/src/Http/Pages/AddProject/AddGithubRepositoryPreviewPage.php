<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Pages\AddProject;

use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Http\Screens\Attributes\Route;
use Domain\Integrations\Data\RepositoryPreviewData;
use Domain\Integrations\Http\Layouts\AddGithubStepPageLayout;
use Domain\Integrations\Http\Resolvers\RepositoryPreviewResolver;
use Override;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Lazy;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The add project dialog's preview of the chosen repository, as the setup's: its branch and commit, cloned when you
 * confirm.
 */
#[TypeScript]
#[Route('/projects/add/github/preview', 'projects.add.github.preview')]
final class AddGithubRepositoryPreviewPage extends AddGithubStepPageLayout
{
    #[Hidden, FromContainer(RepositoryPreviewResolver::class)]
    public RepositoryPreviewResolver $previews;

    /**
     * The repository, its branch and the commit at its tip.
     */
    #[Computed]
    public ClosureLazy|RepositoryPreviewData $preview {
        get => Lazy::closure($this->previews->preview(...));
    }

    /**
     * Where the confirmed repository is posted to be cloned.
     */
    #[Computed]
    public string $confirmHref {
        get => route('setup.connect.github.repositories.store');
    }

    /**
     * Where the step goes once the clone started.
     */
    #[Computed]
    public string $connectingHref {
        get => route('projects.add.github.connecting', absolute: false);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function bodyPath(): string
    {
        return 'components/setups/GithubRepositoryPreviewStep';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function stepTitle(): string
    {
        return $this->previews->preview()->title();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function stepLine(): string
    {
        return $this->previews->preview()->line();
    }

    /**
     * The way back is the repositories.
     */
    #[Override]
    protected function stepBack(): string
    {
        return route('projects.add.github.repositories');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function stepPrimary(): Option
    {
        return new Some(RepositoryPreviewData::confirmAction());
    }
}
