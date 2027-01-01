<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Dialogs;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Http\Attributes\DataResolver;
use App\Http\Attributes\StepComponent;
use App\Http\Data\DialogReferenceData;
use App\Http\Data\NextStepData;
use Domain\Integrations\Data\GithubCommandData;
use Domain\Integrations\Http\Resolvers\SetupGithubAccountResolver;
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
#[StepComponent('components/setups/GithubCommandStep')]
final class GithubCommandDialog extends GithubStepDialog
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
     * Whether the command ran and connected the account, reloaded when that account changes.
     */
    #[Computed]
    public LiveProp|bool $isConnected {
        get => DataResolver::liveReadWithLateEvents(
            $this->setup->isConnected(...),
            $this->setup->connectionEvents(...),
        );
    }

    /**
     * Where the step moves on to once the account is connected.
     */
    #[Computed]
    public NextStepData $nextStep {
        get => NextStepData::opening(DialogReferenceData::to(GithubRepositoriesDialog::class));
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
    protected function stepLine(): Option
    {
        return new None();
    }

    /**
     * The way back is the choice of how to connect to GitHub.
     */
    #[Override]
    protected function stepBack(): DialogReferenceData
    {
        return DialogReferenceData::to(GithubProjectDialog::class);
    }
}
