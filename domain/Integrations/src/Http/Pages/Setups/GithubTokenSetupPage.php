<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Pages\Setups;

use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Http\Data\NextStepData;
use App\Http\Layouts\Setups\SetupStepPageLayout;
use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\Route;
use Domain\Integrations\Data\GithubTokenData;
use Domain\Integrations\Http\Requests\SetupConnectGithubTokenRequest;
use Override;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Lazy;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The setup's personal access token form: Connect checks the token with GitHub and goes on to the repositories.
 */
#[TypeScript]
#[PageRequest(SetupConnectGithubTokenRequest::class)]
#[Route('/setup/github/token', 'setup.connect.github.token')]
final class GithubTokenSetupPage extends SetupStepPageLayout
{
    /**
     * The texts of the token's field.
     */
    #[Computed]
    public ClosureLazy|GithubTokenData $token {
        get => Lazy::closure(static fn (): GithubTokenData => GithubTokenData::from());
    }

    /**
     * Where the token is posted to make the account.
     */
    #[Computed]
    public ClosureLazy|string $connectHref {
        get => Lazy::closure(fn (): string => route('setup.connect.github.account.store'));
    }

    /**
     * Where the step goes once the token connected the account.
     */
    #[Computed]
    public ClosureLazy|NextStepData $repositoriesStep {
        get => Lazy::closure(
            fn (): NextStepData => NextStepData::at(route('setup.connect.github.repositories', absolute: false)),
        );
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function component(): string
    {
        return 'setups/GithubToken';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function title(): string
    {
        return GithubTokenData::title();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function line(): string
    {
        return GithubTokenData::line();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function back(): Option
    {
        return new Some(route('setup.connect.github'));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function primary(): Option
    {
        return new Some(GithubTokenData::primary());
    }
}
