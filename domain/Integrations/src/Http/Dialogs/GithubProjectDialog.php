<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Dialogs;

use App\Http\Attributes\StepComponent;
use App\Http\Data\DialogReferenceData;
use App\Http\Data\NextStepData;
use Domain\Integrations\Http\Pages\Setups\GithubSetupPage;
use Override;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The add project dialog's step that chooses how to connect to GitHub, as the setup's step does: the command for the
 * GitHub CLI, or a personal access token.
 */
#[TypeScript]
#[StepComponent('components/setups/GithubStep')]
final class GithubProjectDialog extends GithubStepDialog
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
    public NextStepData $commandStep {
        get => NextStepData::opening(DialogReferenceData::to(GithubCommandDialog::class));
    }

    /**
     * Where the token way takes the token.
     */
    #[Computed]
    public NextStepData $tokenStep {
        get => NextStepData::opening(DialogReferenceData::to(GithubTokenDialog::class));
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
