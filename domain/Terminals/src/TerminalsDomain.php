<?php

declare(strict_types=1);

namespace Domain\Terminals;

use App\Engine\Domains\Attributes\Registers;
use App\Engine\Domains\Contracts\Domain;
use App\Engine\Domains\DependencyDeclaration;
use App\Engine\Domains\Navigation;
use App\Engine\Sessions\Events\DriverRunEnded;
use App\Engine\Sessions\Events\HookCalled;
use App\Engine\Settings\Enums\SettingGroup;
use App\Engine\Settings\Events\SettingUpdated;
use App\Engine\Settings\SettingDeclaration;
use Domain\Chat\ChatDomain;
use Domain\Core\Agents\AgentsDomain;
use Domain\Core\Agents\Events\AgentSwitched;
use Domain\Core\Agents\Events\AgentUpdated;
use Domain\Core\Inboxes\InboxesDomain;
use Domain\Notifications\NotificationsDomain;
use Domain\Plugins\PluginsDomain;
use Domain\Profiles\ProfilesDomain;
use Domain\Projects\ProjectsDomain;
use Domain\Terminals\Commands\AdvanceMachineMove\AdvanceMachineMoveCommand;
use Domain\Terminals\Commands\AllowTerminalChatContinuation\AllowTerminalChatContinuationCommand;
use Domain\Terminals\Commands\AskAboutTerminalUpdates\AskAboutTerminalUpdatesCommand;
use Domain\Terminals\Commands\ChangeMachineLimit\ChangeMachineLimitCommand;
use Domain\Terminals\Commands\ChooseAgentSettings\ChooseAgentSettingsCommand;
use Domain\Terminals\Commands\ConnectMachine\ConnectMachineCommand;
use Domain\Terminals\Commands\CreateTerminalMessage\CreateTerminalMessageCommand;
use Domain\Terminals\Commands\DeleteTerminalChat\DeleteTerminalChatCommand;
use Domain\Terminals\Commands\DisconnectChatOfEndedRun\DisconnectChatOfEndedRunCommand;
use Domain\Terminals\Commands\DisconnectTerminalChat\DisconnectTerminalChatCommand;
use Domain\Terminals\Commands\EndQuietTerminalRun\EndQuietTerminalRunCommand;
use Domain\Terminals\Commands\EndTerminalQuestion\EndTerminalQuestionCommand;
use Domain\Terminals\Commands\MoveMachineAgent\MoveMachineAgentCommand;
use Domain\Terminals\Commands\OfferMachine\OfferMachineCommand;
use Domain\Terminals\Commands\OpenTerminalQuestion\OpenTerminalQuestionCommand;
use Domain\Terminals\Commands\PrepareMachineChat\PrepareMachineChatCommand;
use Domain\Terminals\Commands\ReconnectTerminalChat\ReconnectTerminalChatCommand;
use Domain\Terminals\Commands\RecordFailedRestart\RecordFailedRestartCommand;
use Domain\Terminals\Commands\RecordTerminalUpdate\RecordTerminalUpdateCommand;
use Domain\Terminals\Commands\RecordTypedSettings\RecordTypedSettingsCommand;
use Domain\Terminals\Commands\RefuseMachineMove\RefuseMachineMoveCommand;
use Domain\Terminals\Commands\RefuseTerminalChatContinuation\RefuseTerminalChatContinuationCommand;
use Domain\Terminals\Commands\RemoveMachine\RemoveMachineCommand;
use Domain\Terminals\Commands\RenewTerminalChatConnection\RenewTerminalChatConnectionCommand;
use Domain\Terminals\Commands\ReportMachine\ReportMachineCommand;
use Domain\Terminals\Commands\ReportMachineWait\ReportMachineWaitCommand;
use Domain\Terminals\Commands\RequestTerminalChatContinuation\RequestTerminalChatContinuationCommand;
use Domain\Terminals\Commands\StartLocalAgent\StartLocalAgentCommand;
use Domain\Terminals\Commands\StartLocalAgentAgain\StartLocalAgentAgainCommand;
use Domain\Terminals\Commands\StartMachineAgent\StartMachineAgentCommand;
use Domain\Terminals\Commands\StartTerminalSession\StartTerminalSessionCommand;
use Domain\Terminals\Commands\StopMachineAgent\StopMachineAgentCommand;
use Domain\Terminals\Commands\WithdrawTerminalChatContinuation\WithdrawTerminalChatContinuationCommand;
use Domain\Terminals\Files\ClientFilesFile;
use Domain\Terminals\Files\LoginFilesFile;
use Domain\Terminals\Files\SkipFlagsFile;
use Domain\Terminals\Http\Extensions\ContinuationPagePart;
use Domain\Terminals\Http\Extensions\TerminalAgentMenuExtension;
use Domain\Terminals\Http\Extensions\TerminalChatNotice;
use Domain\Terminals\Http\Extensions\TerminalFolderShell;
use Domain\Terminals\Http\Extensions\TerminalProjectAgents;
use Domain\Terminals\Http\Extensions\TerminalWorkingProject;
use Domain\Terminals\Http\Extensions\TypedChoice;
use Domain\Terminals\Http\Menus\MoveMachineChatMenuExtension;
use Domain\Terminals\Http\Pages\MachinesPage;
use Domain\Terminals\Http\Settings\MachinesSection;
use Domain\Terminals\Installers\MachineInstaller;
use Domain\Terminals\Jobs\EndQuietTerminalRun;
use Domain\Terminals\Jobs\ResumeMachineMoves;
use Domain\Terminals\Listeners\DisconnectChatOfEndedRun;
use Domain\Terminals\Listeners\FollowTerminalQuestion;
use Domain\Terminals\Listeners\SignalSettingsChange;
use Domain\Terminals\Listeners\WriteMachineNetwork;
use Domain\Terminals\Mcp\Tools\IndexMachinesTool;
use Domain\Terminals\Mcp\Tools\MoveMachineAgentTool;
use Domain\Terminals\Menus\ConnectionMenu;
use Domain\Terminals\Menus\DisconnectedMenu;
use Domain\Terminals\Menus\DriverSessionsMenu;
use Domain\Terminals\Menus\JournalOfflineMenu;
use Domain\Terminals\Menus\LeftoverLoginsMenu;
use Domain\Terminals\Menus\MachineConfirmationMenu;
use Domain\Terminals\Menus\MachineConnectMenu;
use Domain\Terminals\Menus\MachineHomeMenu;
use Domain\Terminals\Menus\MachineLimitMenu;
use Domain\Terminals\Menus\MachineUpdatesMenu;
use Domain\Terminals\Menus\MachineWindowMenu;
use Domain\Terminals\Menus\ProfileMenu;
use Domain\Terminals\Menus\ProjectFilesMenu;
use Domain\Terminals\Menus\RenewClientMenu;
use Domain\Terminals\Menus\RunningConversationsMenu;
use Domain\Terminals\Menus\SwitchKeyMenu;
use Domain\Terminals\Menus\UpdatesMenu;
use Domain\Terminals\Menus\WaitingForOwnerMenu;
use Domain\Terminals\Models\Machine;
use Domain\Terminals\Models\MachineAgent;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Runners\LocalAgentStarter;
use Domain\Terminals\Runners\NamedMachineStarter;
use Domain\Terminals\Runners\TerminalAgentRunner;
use Domain\Terminals\States\ClosingWordsState;
use Domain\Terminals\States\TerminalChatState;
use Domain\Terminals\Support\ChatFolderSizeGauge;
use Domain\Terminals\Support\MachineCopySource;
use Domain\Terminals\Support\MachineNetwork;
use Domain\Terminals\Support\TemporarySizeGauge;
use Domain\Terminals\Support\TerminalChatMachines;
use Domain\Terminals\Support\TerminalUpdateOffer;
use Domain\Terminals\Support\UnsentTextWriter;
use Override;

/**
 * The Terminals domain: Claude or Codex started on the user's own machine, in a linked folder, as an agent of the
 * journal.
 */
#[Registers(
    models: [
        'terminal_chat' => TerminalChat::class,
        'machine' => Machine::class,
        'machine_agent' => MachineAgent::class,
    ],
    commands: [
        ChangeMachineLimitCommand::class,
        OfferMachineCommand::class,
        ConnectMachineCommand::class,
        RemoveMachineCommand::class,
        ReportMachineCommand::class,
        ReportMachineWaitCommand::class,
        StartMachineAgentCommand::class,
        StopMachineAgentCommand::class,
        MoveMachineAgentCommand::class,
        AdvanceMachineMoveCommand::class,
        RefuseMachineMoveCommand::class,
        PrepareMachineChatCommand::class,
        StartTerminalSessionCommand::class,
        StartLocalAgentCommand::class,
        StartLocalAgentAgainCommand::class,
        CreateTerminalMessageCommand::class,
        RenewTerminalChatConnectionCommand::class,
        DisconnectTerminalChatCommand::class,
        DisconnectChatOfEndedRunCommand::class,
        EndQuietTerminalRunCommand::class,
        DeleteTerminalChatCommand::class,
        RequestTerminalChatContinuationCommand::class,
        AllowTerminalChatContinuationCommand::class,
        RefuseTerminalChatContinuationCommand::class,
        WithdrawTerminalChatContinuationCommand::class,
        ReconnectTerminalChatCommand::class,
        RecordTypedSettingsCommand::class,
        RecordTerminalUpdateCommand::class,
        RecordFailedRestartCommand::class,
        AskAboutTerminalUpdatesCommand::class,
        ChooseAgentSettingsCommand::class,
        OpenTerminalQuestionCommand::class,
        EndTerminalQuestionCommand::class,
    ],
    states: [TerminalChatState::class, ClosingWordsState::class],
    tools: [IndexMachinesTool::class, MoveMachineAgentTool::class],
    pages: [ConnectionMenu::class, ProjectFilesMenu::class, ProfileMenu::class, MachinesPage::class],
    extensions: [
        MachinesSection::class,
        TerminalAgentRunner::class,
        LocalAgentStarter::class,
        NamedMachineStarter::class,
        TerminalAgentMenuExtension::class,
        ContinuationPagePart::class,
        TerminalProjectAgents::class,
        TerminalWorkingProject::class,
        TerminalFolderShell::class,
        TerminalChatNotice::class,
        TypedChoice::class,
        DisconnectedMenu::class,
        JournalOfflineMenu::class,
        LeftoverLoginsMenu::class,
        MachineConfirmationMenu::class,
        MachineConnectMenu::class,
        MachineHomeMenu::class,
        MachineLimitMenu::class,
        MachineUpdatesMenu::class,
        MachineInstaller::class,
        MachineWindowMenu::class,
        RenewClientMenu::class,
        DriverSessionsMenu::class,
        RunningConversationsMenu::class,
        SwitchKeyMenu::class,
        UpdatesMenu::class,
        WaitingForOwnerMenu::class,
        ClientFilesFile::class,
        LoginFilesFile::class,
        SkipFlagsFile::class,
        EndQuietTerminalRun::class,
        ResumeMachineMoves::class,
        MoveMachineChatMenuExtension::class,
        TerminalChatMachines::class,
        MachineCopySource::class,
        TemporarySizeGauge::class,
        ChatFolderSizeGauge::class,
        UnsentTextWriter::class,
    ],
)]
final readonly class TerminalsDomain implements Domain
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
                AgentsDomain::class,
                ChatDomain::class,
                InboxesDomain::class,
                NotificationsDomain::class,
                ProfilesDomain::class,
                ProjectsDomain::class,
            ],
            optional: [PluginsDomain::class],
        );
    }

    #[Override]
    public function listeners(): array
    {
        return [
            DriverRunEnded::class => [DisconnectChatOfEndedRun::class],
            AgentUpdated::class => [SignalSettingsChange::class],
            AgentSwitched::class => [SignalSettingsChange::class],
            HookCalled::class => [FollowTerminalQuestion::class],
            SettingUpdated::class => [WriteMachineNetwork::class],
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
        return [dirname(__DIR__).'/routes/web.php'];
    }

    #[Override]
    public function settings(): array
    {
        return [
            MachineNetwork::declaration(),
            SettingDeclaration::switch(
                TerminalUpdateOffer::SETTING,
                __('terminals.settings.updates_by_themselves.label'),
                __('terminals.settings.updates_by_themselves.description'),
                SettingGroup::System,
                isOnByDefault: true,
            ),
        ];
    }

    #[Override]
    public function navigation(): Navigation
    {
        return Navigation::none();
    }
}
