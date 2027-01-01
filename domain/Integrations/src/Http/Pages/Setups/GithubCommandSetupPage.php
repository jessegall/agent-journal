<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Pages\Setups;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Http\Attributes\DataResolver;
use App\Http\Data\NextStepData;
use App\Http\Layouts\Setups\SetupStepPageLayout;
use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\Route;
use Domain\Integrations\Data\GithubCommandData;
use Domain\Integrations\Http\Requests\SetupConnectGithubCommandRequest;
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
 * The setup's step with the command that sends the GitHub CLI's token to the journal, waiting until it runs and then
 * moving on by itself.
 */
#[TypeScript]
#[PageRequest(SetupConnectGithubCommandRequest::class)]
#[Route('/setup/github/command', 'setup.connect.github.command')]
final class GithubCommandSetupPage extends SetupStepPageLayout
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
    public ClosureLazy|NextStepData $nextStep {
        get => Lazy::closure(fn (): NextStepData => NextStepData::at(route('setup.connect.github.repositories')));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function component(): string
    {
        return 'setups/GithubCommand';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function title(): string
    {
        return GithubCommandData::title();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function line(): Option
    {
        return new None();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function isWide(): bool
    {
        return true;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function back(): Option
    {
        return new Some(route('setup.connect.github'));
    }
}
