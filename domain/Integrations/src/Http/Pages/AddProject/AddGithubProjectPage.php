<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Pages\AddProject;

use App\Http\Screens\Attributes\Route;
use Domain\Integrations\Http\Pages\Setups\GithubSetupPage;
use Domain\Projects\Http\Layouts\AddProjectStepPageLayout;
use Override;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The add project dialog's step that chooses how to connect to GitHub, as the setup's step does: the command for the
 * GitHub CLI, or a personal access token.
 */
#[TypeScript]
#[Route('/projects/add/github', 'projects.add.github')]
final class AddGithubProjectPage extends AddProjectStepPageLayout
{
    /**
     * Where the command way makes the account that waits for the command.
     */
    #[Computed]
    public string $commandHref {
        get => route('setup.connect.github.account.store');
    }

    /**
     * Where the command way shows the command, once the account is made.
     */
    #[Computed]
    public string $commandStepHref {
        get => route('projects.add.github.command', absolute: false);
    }

    /**
     * Where the token way asks for the token.
     */
    #[Computed]
    public string $tokenHref {
        get => route('projects.add.github.token');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function stepComponentPath(): string
    {
        return 'components/setups/GithubStep';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function stepTitle(): string
    {
        return GithubSetupPage::stepTitle();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function stepLine(): string
    {
        return GithubSetupPage::stepLine();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function stepOptions(): array
    {
        return GithubSetupPage::wayOptions();
    }
}
