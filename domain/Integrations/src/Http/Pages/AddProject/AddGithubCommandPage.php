<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Pages\AddProject;

use App\Http\Attributes\DataResolver;
use App\Http\Screens\Attributes\Route;
use Domain\Integrations\Data\GithubCommandData;
use Domain\Integrations\Events\IntegrationAccountEvent;
use Domain\Integrations\Http\Resolvers\SetupGithubAccountResolver;
use Domain\Projects\Http\Layouts\AddProjectStepPageLayout;
use Inertia\LiveProp;
use Override;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Lazy;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The add project dialog's step with the command that sends the GitHub CLI's token to the journal, as the setup's
 * step: it waits until the command runs and then moves on by itself.
 */
#[TypeScript]
#[Route('/projects/add/github/command', 'projects.add.github.command')]
final class AddGithubCommandPage extends AddProjectStepPageLayout
{
    #[Hidden, FromContainer(SetupGithubAccountResolver::class)]
    public SetupGithubAccountResolver $setup;

    /**
     * The command, when it stops working, and the step's texts.
     */
    #[Computed]
    public ClosureLazy|GithubCommandData $githubCommand {
        get => Lazy::closure(fn (): GithubCommandData => GithubCommandData::from($this->setup->account()));
    }

    /**
     * Whether the command ran and connected the account, reloaded when an account changes.
     */
    #[Computed]
    public LiveProp|bool $isConnected {
        get => DataResolver::liveReadOf($this->setup->isConnected(...), [IntegrationAccountEvent::class]);
    }

    /**
     * Where the step moves on to once the account is connected.
     */
    #[Computed]
    public string $nextHref {
        get => route('projects.add.github.repositories');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function stepComponentPath(): string
    {
        return 'components/setups/GithubCommandStep';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function stepTitle(): string
    {
        return GithubCommandData::title();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function stepLine(): string
    {
        return GithubCommandData::line();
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
