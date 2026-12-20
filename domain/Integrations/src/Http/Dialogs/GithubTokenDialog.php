<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Dialogs;

use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Http\Attributes\StepComponent;
use App\Http\Data\DialogReferenceData;
use App\Http\Data\NextStepData;
use Domain\Integrations\Data\GithubTokenData;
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
#[StepComponent('components/setups/GithubTokenStep')]
final class GithubTokenDialog extends GithubStepDialog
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
    public NextStepData $repositoriesStep {
        get => NextStepData::opening(DialogReferenceData::to(GithubRepositoriesDialog::class));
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
    protected function stepBack(): DialogReferenceData
    {
        return DialogReferenceData::to(GithubProjectDialog::class);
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
