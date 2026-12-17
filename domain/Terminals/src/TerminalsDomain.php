<?php

declare(strict_types=1);

namespace Domain\Terminals;

use App\Engine\Domains\Contracts\Domain;
use App\Engine\Domains\Contracts\ScheduledJobProvider;
use App\Engine\Domains\DependencyDeclaration;
use App\Engine\Domains\Navigation;
use App\Engine\Domains\ScheduledJob;
use App\Engine\Drivers\Contracts\AgentRunnerProvider;
use App\Engine\Search\Contracts\SearchProvider;
use App\Engine\Search\NothingToSearch;
use App\Engine\Sessions\Events\DriverRunEnded;
use App\Http\Menus\Contracts\MenuExtensionProvider;
use App\Http\Pages\Contracts\ReaderExtensionProvider;
use App\Http\Screens\Contracts\ScreenProvider;
use App\Http\TerminalMenus\Contracts\PregeneratedFileProvider;
use Domain\Chat\ChatDomain;
use Domain\Core\Actors\ActorsDomain;
use Domain\Core\Agents\AgentsDomain;
use Domain\Core\Inboxes\InboxesDomain;
use Domain\Profiles\ProfilesDomain;
use Domain\Projects\ProjectsDomain;
use Domain\Terminals\Commands\AllowTerminalChatContinuation\AllowTerminalChatContinuationCommand;
use Domain\Terminals\Commands\CreateTerminalMessage\CreateTerminalMessageCommand;
use Domain\Terminals\Commands\DeleteTerminalChat\DeleteTerminalChatCommand;
use Domain\Terminals\Commands\DisconnectTerminalChat\DisconnectTerminalChatCommand;
use Domain\Terminals\Commands\ReconnectTerminalChat\ReconnectTerminalChatCommand;
use Domain\Terminals\Commands\RenewTerminalChatConnection\RenewTerminalChatConnectionCommand;
use Domain\Terminals\Commands\RequestTerminalChatContinuation\RequestTerminalChatContinuationCommand;
use Domain\Terminals\Commands\StartTerminalSession\StartTerminalSessionCommand;
use Domain\Terminals\Files\ClientFilesFile;
use Domain\Terminals\Http\Extensions\ContinuationReaderExtension;
use Domain\Terminals\Http\Extensions\TerminalAgentMenuExtension;
use Domain\Terminals\Jobs\EndQuietTerminalRun;
use Domain\Terminals\Listeners\DisconnectChatOfEndedRun;
use Domain\Terminals\Menus\ConnectionMenu;
use Domain\Terminals\Menus\ProfileMenu;
use Domain\Terminals\Menus\ProjectFilesMenu;
use Domain\Terminals\Runners\TerminalAgentRunner;
use Domain\Terminals\States\ClosingWordsState;
use Domain\Terminals\States\TerminalChatState;
use Override;

/**
 * The Terminals domain: Claude or Codex started on the user's own machine, in a linked folder, as an agent of the
 * journal.
 */
final readonly class TerminalsDomain implements AgentRunnerProvider, Domain, MenuExtensionProvider, PregeneratedFileProvider, ReaderExtensionProvider, ScheduledJobProvider, ScreenProvider
{
    #[Override]
    public function title(): string
    {
        return __('terminals.domain.title');
    }

    #[Override]
    public function description(): string
    {
        return __('terminals.domain.description');
    }

    #[Override]
    public function dependencies(): DependencyDeclaration
    {
        return new DependencyDeclaration(
            required: [
                ActorsDomain::class,
                AgentsDomain::class,
                ChatDomain::class,
                InboxesDomain::class,
                ProjectsDomain::class,
            ],
            optional: [
                ProfilesDomain::class,
            ],
        );
    }

    #[Override]
    public function api(): string
    {
        return TerminalsApi::class;
    }

    #[Override]
    public function commands(): array
    {
        return [
            StartTerminalSessionCommand::class,
            CreateTerminalMessageCommand::class,
            RenewTerminalChatConnectionCommand::class,
            DisconnectTerminalChatCommand::class,
            DeleteTerminalChatCommand::class,
            RequestTerminalChatContinuationCommand::class,
            AllowTerminalChatContinuationCommand::class,
            ReconnectTerminalChatCommand::class,
        ];
    }

    #[Override]
    public function tools(): array
    {
        return [];
    }

    #[Override]
    public function listeners(): array
    {
        return [
            DriverRunEnded::class => [
                DisconnectChatOfEndedRun::class,
            ],
        ];
    }

    #[Override]
    public function migrations(): string
    {
        return dirname(__DIR__).'/database/migrations';
    }

    #[Override]
    public function routes(): array
    {
        return [
            dirname(__DIR__).'/routes/web.php',
        ];
    }

    #[Override]
    public function recordTypes(): array
    {
        return [];
    }

    #[Override]
    public function searchProvider(): SearchProvider
    {
        return new NothingToSearch();
    }

    #[Override]
    public function settings(): array
    {
        return [];
    }

    #[Override]
    public function states(): array
    {
        return [
            TerminalChatState::class,
            ClosingWordsState::class,
        ];
    }

    #[Override]
    public function navigation(): Navigation
    {
        return Navigation::none();
    }

    #[Override]
    public function agentRunners(): array
    {
        return [
            TerminalAgentRunner::class,
        ];
    }

    #[Override]
    public function scheduledJobs(): array
    {
        return [
            ScheduledJob::from(['job' => EndQuietTerminalRun::class, 'minutes' => 1]),
        ];
    }

    #[Override]
    public function pregeneratedFiles(): array
    {
        return [
            ClientFilesFile::class,
        ];
    }

    #[Override]
    public function menuExtensions(): array
    {
        return [
            TerminalAgentMenuExtension::class,
        ];
    }

    #[Override]
    public function readerExtensions(): array
    {
        return [
            ContinuationReaderExtension::class,
        ];
    }

    #[Override]
    public function screens(): array
    {
        return [
            ConnectionMenu::class,
            ProjectFilesMenu::class,
            ProfileMenu::class,
        ];
    }
}
