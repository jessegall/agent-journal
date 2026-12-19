<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Pages\AddProject;

use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Http\Screens\Attributes\Route;
use Domain\Integrations\Data\GithubTokenData;
use Domain\Integrations\Http\Layouts\AddGithubStepPageLayout;
use Override;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Lazy;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The add project dialog's personal access token form, as the setup's: Connect checks the token with GitHub and goes on
 * to the repositories.
 */
#[TypeScript]
#[Route('/projects/add/github/token', 'projects.add.github.token')]
final class AddGithubTokenPage extends AddGithubStepPageLayout
{
    /**
     * The texts of the token's field.
     */
    #[Computed]
    public ClosureLazy|GithubTokenData $token {
        get => Lazy::closure(static fn (): GithubTokenData => GithubTokenData::from([]));
    }

    /**
     * Where the token is posted to make the account.
     */
    #[Computed]
    public string $connectHref {
        get => route('setup.connect.github.account.store');
    }

    /**
     * Where the step goes once the token connected the account.
     */
    #[Computed]
    public string $repositoriesHref {
        get => route('projects.add.github.repositories', absolute: false);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function bodyPath(): string
    {
        return 'components/setups/GithubTokenStep';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function stepTitle(): string
    {
        return GithubTokenData::title();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function stepLine(): string
    {
        return GithubTokenData::line();
    }

    /**
     * The way back is the choice of how to connect to GitHub.
     */
    #[Override]
    protected function stepBack(): string
    {
        return route('projects.add.github');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function stepPrimary(): Option
    {
        return new Some(GithubTokenData::primary());
    }
}
