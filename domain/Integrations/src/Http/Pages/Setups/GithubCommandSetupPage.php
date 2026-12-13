<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Pages\Setups;

use App\Http\Attributes\DataResolver;
use App\Http\Layouts\Setups\SetupStepPageLayout;
use Domain\Integrations\Events\IntegrationAccountEvent;
use Domain\Integrations\Http\Resolvers\SetupGithubAccountResolver;
use Inertia\LiveProp;
use Override;
use PhpOption\Option;
use PhpOption\Some;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The command that connects the setup's GitHub account where the GitHub CLI is signed in, waiting until it runs and
 * then moving on by itself.
 */
#[TypeScript]
final class GithubCommandSetupPage extends SetupStepPageLayout
{
    #[Hidden, FromContainer(SetupGithubAccountResolver::class)]
    public SetupGithubAccountResolver $setup;

    public string $continueLabel = 'Continue';

    public string $commandLine = 'Run this on your machine, where the GitHub CLI is signed in:';

    public string $showLabel = 'Show';

    public string $copyLabel = 'Copy';

    public string $copiedLabel = 'Copied';

    public string $waitingLabel = 'Waiting for you to run the command';

    public string $expiresLabel = 'Expires at';

    /**
     * The command that sends the CLI's token to the journal; empty once the account no longer waits.
     */
    #[Computed]
    public string $command {
        get => $this->setup->account()->connect_command->getOrElse('');
    }

    /**
     * When the command stops working, as an ISO 8601 time the page shows on the viewer's own clock.
     */
    #[Computed]
    public string $expiresAt {
        get => $this->setup->account()->code_expires_at->toIso8601String();
    }

    /**
     * Whether the account is connected, so the step moves on; reloaded as the account changes.
     */
    #[Computed]
    public LiveProp|bool $isConnected {
        get => DataResolver::liveReadOf($this->readIsConnected(...), [IntegrationAccountEvent::class]);
    }

    /**
     * Where the step goes once the account is connected: the repository picker.
     */
    #[Computed]
    public string $nextHref {
        get => route('setup.connect.github.repositories');
    }

    /**
     * The step under the Integrations domain's setup pages.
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
    protected function title(): string
    {
        return 'GitHub CLI on your machine';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function line(): string
    {
        return 'Run one command where the GitHub CLI is signed in.';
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

    /**
     * Whether the setup's account is connected.
     */
    private function readIsConnected(): bool
    {
        return $this->setup->account()->login->isDefined();
    }
}
