<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Pages\Setups;

use App\Http\Attributes\DataResolver;
use App\Http\Layouts\Setups\SetupStepPageLayout;
use App\Http\Pages\Setups\Data\SetupActionData;
use Domain\Integrations\Events\IntegrationAccountEvent;
use Domain\Integrations\Http\Resolvers\SetupGithubAccountResolver;
use Inertia\LiveProp;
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
        get => route('setup.github.repositories');
    }

    /**
     * Where Back goes: the ways to connect to GitHub.
     */
    #[Computed]
    public string $backHref {
        get => route('setup.github');
    }

    /**
     * The step under the Integrations domain's setup pages.
     */
    public function component(): string
    {
        return 'setups/GithubCommand';
    }

    protected function title(): string
    {
        return 'GitHub CLI on your machine';
    }

    protected function line(): string
    {
        return 'Run one command where the GitHub CLI is signed in.';
    }

    protected function stage(): Option
    {
        return new Some(2);
    }

    protected function stageCount(): int
    {
        return 4;
    }

    protected function isWide(): bool
    {
        return true;
    }

    protected function back(): Option
    {
        return new Some(SetupActionData::from(['label' => 'Back']));
    }

    // ----------[ Internals ]----------

    /**
     * Whether the setup's account is connected.
     */
    private function readIsConnected(): bool
    {
        return $this->setup->account()->login->isDefined();
    }
}
