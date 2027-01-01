<?php

declare(strict_types=1);

namespace Domain\Terminals;

use App\Engine\Domains\Attributes\HelpIcon;
use App\Engine\Domains\Attributes\Registers;
use App\Engine\Domains\Contracts\Domain;
use App\Engine\Domains\DependencyDeclaration;
use App\Engine\Domains\Navigation;
use App\Engine\Sessions\Events\DriverRunEnded;
use App\Engine\Sessions\Events\HookCalled;
use App\Engine\Settings\Enums\SettingGroup;
use App\Engine\Settings\SettingDeclaration;
use App\Enums\Icon;
use Domain\Chat\ChatDomain;
use Domain\Core\Agents\AgentsDomain;
use Domain\Core\Agents\Events\AgentAbilitiesSwitched;
use Domain\Core\Agents\Events\AgentAccountChosen;
use Domain\Core\Agents\Events\AgentCompactWindowTaken;
use Domain\Core\Agents\Events\AgentInheritedSizeChanged;
use Domain\Core\Agents\Events\AgentRestarted;
use Domain\Core\Agents\Events\AgentStopRequested;
use Domain\Core\Agents\Events\AgentSwitched;
use Domain\Core\Agents\Events\AgentUpdated;
use Domain\Core\Inboxes\Events\InboxArchived;
use Domain\Core\Inboxes\Events\InboxDeleted;
use Domain\Core\Inboxes\InboxesDomain;
use Domain\Machines\MachinesDomain;
use Domain\Notifications\NotificationsDomain;
use Domain\Plugins\PluginsDomain;
use Domain\Profiles\ProfilesDomain;
use Domain\Projects\Events\ProjectLinkFolderUnlinked;
use Domain\Projects\ProjectsDomain;
use Domain\Terminals\Commands\AdvanceMachineMove\AdvanceMachineMoveCommand;
use Domain\Terminals\Commands\AllowTerminalChatContinuation\AllowTerminalChatContinuationCommand;
use Domain\Terminals\Commands\AllowTerminalRestart\AllowTerminalRestartCommand;
use Domain\Terminals\Commands\AskAboutTerminalMenu\AskAboutTerminalMenuCommand;
use Domain\Terminals\Commands\AskAboutTerminalUpdates\AskAboutTerminalUpdatesCommand;
use Domain\Terminals\Commands\AskTerminalRunToLeave\AskTerminalRunToLeaveCommand;
use Domain\Terminals\Commands\ChooseAgentSettings\ChooseAgentSettingsCommand;
use Domain\Terminals\Commands\ChooseTerminalMenuLine\ChooseTerminalMenuLineCommand;
use Domain\Terminals\Commands\ContinueTerminalChatHeadless\ContinueTerminalChatHeadlessCommand;
use Domain\Terminals\Commands\CreateTerminalMessage\CreateTerminalMessageCommand;
use Domain\Terminals\Commands\DisconnectChatOfEndedRun\DisconnectChatOfEndedRunCommand;
use Domain\Terminals\Commands\DisconnectTerminalChat\DisconnectTerminalChatCommand;
use Domain\Terminals\Commands\EndFirstStart\EndFirstStartCommand;
use Domain\Terminals\Commands\EndQuietTerminalRun\EndQuietTerminalRunCommand;
use Domain\Terminals\Commands\EndTerminalQuestion\EndTerminalQuestionCommand;
use Domain\Terminals\Commands\FinishTerminalMenu\FinishTerminalMenuCommand;
use Domain\Terminals\Commands\ForgetStartFailure\ForgetStartFailureCommand;
use Domain\Terminals\Commands\ForgetTerminalMenu\ForgetTerminalMenuCommand;
use Domain\Terminals\Commands\ForgetTerminalStart\ForgetTerminalStartCommand;
use Domain\Terminals\Commands\HoldBackTerminalStart\HoldBackTerminalStartCommand;
use Domain\Terminals\Commands\MoveMachineAgent\MoveMachineAgentCommand;
use Domain\Terminals\Commands\NoteOwnFlags\NoteOwnFlagsCommand;
use Domain\Terminals\Commands\NoteTerminalNeeded\NoteTerminalNeededCommand;
use Domain\Terminals\Commands\OpenTerminalQuestion\OpenTerminalQuestionCommand;
use Domain\Terminals\Commands\ReconnectTerminalChat\ReconnectTerminalChatCommand;
use Domain\Terminals\Commands\RecordAccountChangeWait\RecordAccountChangeWaitCommand;
use Domain\Terminals\Commands\RecordRemadeCopy\RecordRemadeCopyCommand;
use Domain\Terminals\Commands\RecordStartFailure\RecordStartFailureCommand;
use Domain\Terminals\Commands\RecordTerminalMachine\RecordTerminalMachineCommand;
use Domain\Terminals\Commands\RecordTerminalUpdate\RecordTerminalUpdateCommand;
use Domain\Terminals\Commands\RecordTerminalUpdateQuestion\RecordTerminalUpdateQuestionCommand;
use Domain\Terminals\Commands\RecordTypedSettings\RecordTypedSettingsCommand;
use Domain\Terminals\Commands\RefuseMachineMove\RefuseMachineMoveCommand;
use Domain\Terminals\Commands\RefuseTerminalChatContinuation\RefuseTerminalChatContinuationCommand;
use Domain\Terminals\Commands\RefuseTerminalStart\RefuseTerminalStartCommand;
use Domain\Terminals\Commands\RegisterTerminalSession\RegisterTerminalSessionCommand;
use Domain\Terminals\Commands\RenewTerminalChatConnection\RenewTerminalChatConnectionCommand;
use Domain\Terminals\Commands\ReportCutOffTurn\ReportCutOffTurnCommand;
use Domain\Terminals\Commands\ReportMachine\ReportMachineCommand;
use Domain\Terminals\Commands\ReportMachineWait\ReportMachineWaitCommand;
use Domain\Terminals\Commands\RequestTerminalChatContinuation\RequestTerminalChatContinuationCommand;
use Domain\Terminals\Commands\RetryFirstStart\RetryFirstStartCommand;
use Domain\Terminals\Commands\StopMachineAgent\StopMachineAgentCommand;
use Domain\Terminals\Commands\StopTerminalStart\StopTerminalStartCommand;
use Domain\Terminals\Commands\WantTerminalStart\WantTerminalStartCommand;
use Domain\Terminals\Commands\WithdrawTerminalChatContinuation\WithdrawTerminalChatContinuationCommand;
use Domain\Terminals\Files\ClientFilesFile;
use Domain\Terminals\Files\DriversFile;
use Domain\Terminals\Files\LoginFilesFile;
use Domain\Terminals\Files\SkipFlagsFile;
use Domain\Terminals\Http\Extensions\ContinuationPagePart;
use Domain\Terminals\Http\Extensions\OldFolderServiceNotice;
use Domain\Terminals\Http\Extensions\TerminalChatNotice;
use Domain\Terminals\Http\Extensions\TerminalFolderReader;
use Domain\Terminals\Http\Extensions\TerminalFolderShell;
use Domain\Terminals\Http\Extensions\TerminalOwnCopy;
use Domain\Terminals\Http\Extensions\TerminalProjectAgents;
use Domain\Terminals\Http\Extensions\TerminalWaitingStartsNews;
use Domain\Terminals\Http\Extensions\TerminalWorkingProject;
use Domain\Terminals\Http\Extensions\TypedChoice;
use Domain\Terminals\Http\Menus\CopyTerminalCommandChatMenuExtension;
use Domain\Terminals\Http\Menus\MoveMachineChatMenuExtension;
use Domain\Terminals\Jobs\EndOverdueFirstStarts;
use Domain\Terminals\Jobs\EndQuietTerminalRun;
use Domain\Terminals\Jobs\ResumeMachineMoves;
use Domain\Terminals\Listeners\AskRestartedStart;
use Domain\Terminals\Listeners\DisconnectChatOfEndedRun;
use Domain\Terminals\Listeners\EndFirstStartsOfClosedChat;
use Domain\Terminals\Listeners\EndProgramOfOtherProvider;
use Domain\Terminals\Listeners\FollowChosenAccount;
use Domain\Terminals\Listeners\FollowTerminalQuestion;
use Domain\Terminals\Listeners\ForgetStartsOfUnlinkedProject;
use Domain\Terminals\Listeners\NoteRefusedTool;
use Domain\Terminals\Listeners\SignalSettingsChange;
use Domain\Terminals\Listeners\StopWaitingStart;
use Domain\Terminals\Marks\PressedMenuMark;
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
use Domain\Terminals\Models\MachineAgent;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Models\TerminalMenu;
use Domain\Terminals\Runners\HeadlessStartDriver;
use Domain\Terminals\Runners\MachineStartDriver;
use Domain\Terminals\Runners\TerminalAgentRunner;
use Domain\Terminals\Runners\TerminalStartDriver;
use Domain\Terminals\States\ClosingWordsState;
use Domain\Terminals\States\LostMonitorsState;
use Domain\Terminals\States\TerminalChatState;
use Domain\Terminals\Support\AgentPriorityGauge;
use Domain\Terminals\Support\ChatFolderSizeGauge;
use Domain\Terminals\Support\ChatFolderStorage;
use Domain\Terminals\Support\MachineCacheStorage;
use Domain\Terminals\Support\MachineCopySource;
use Domain\Terminals\Support\MachineDisks;
use Domain\Terminals\Support\MachineKeptCopies;
use Domain\Terminals\Support\TemporarySizeGauge;
use Domain\Terminals\Support\TerminalAccountWait;
use Domain\Terminals\Support\TerminalChatFolders;
use Domain\Terminals\Support\TerminalChatMachines;
use Domain\Terminals\Support\TerminalMachineWork;
use Domain\Terminals\Support\TerminalUpdateOffer;
use Domain\Terminals\Support\TerminalWorkerFiles;
use Domain\Terminals\Support\UnattendedRunProcesses;
use Override;

/**
 * The Terminals domain: Claude or Codex started on the user's own machine, in a linked folder, as an agent of the
 * journal.
 */
#[HelpIcon(Icon::Laptop)]
#[Registers(
    models: [
        'terminal_chat' => TerminalChat::class,
        'machine_agent' => MachineAgent::class,
        'terminal_menu' => TerminalMenu::class,
    ],
    commands: [
        ReportMachineCommand::class,
        ReportMachineWaitCommand::class,
        StopMachineAgentCommand::class,
        MoveMachineAgentCommand::class,
        AdvanceMachineMoveCommand::class,
        RefuseMachineMoveCommand::class,
        RegisterTerminalSessionCommand::class,
        CreateTerminalMessageCommand::class,
        RenewTerminalChatConnectionCommand::class,
        DisconnectTerminalChatCommand::class,
        DisconnectChatOfEndedRunCommand::class,
        RecordAccountChangeWaitCommand::class,
        ReportCutOffTurnCommand::class,
        AllowTerminalRestartCommand::class,
        EndQuietTerminalRunCommand::class,
        RequestTerminalChatContinuationCommand::class,
        AllowTerminalChatContinuationCommand::class,
        RefuseTerminalChatContinuationCommand::class,
        WithdrawTerminalChatContinuationCommand::class,
        ReconnectTerminalChatCommand::class,
        RecordRemadeCopyCommand::class,
        NoteOwnFlagsCommand::class,
        RecordTypedSettingsCommand::class,
        RecordTerminalUpdateCommand::class,
        ContinueTerminalChatHeadlessCommand::class,
        HoldBackTerminalStartCommand::class,
        WantTerminalStartCommand::class,
        RecordTerminalMachineCommand::class,
        RefuseTerminalStartCommand::class,
        StopTerminalStartCommand::class,
        EndFirstStartCommand::class,
        RetryFirstStartCommand::class,
        ForgetTerminalStartCommand::class,
        RecordStartFailureCommand::class,
        ForgetStartFailureCommand::class,
        AskTerminalRunToLeaveCommand::class,
        NoteTerminalNeededCommand::class,
        RecordTerminalUpdateQuestionCommand::class,
        AskAboutTerminalUpdatesCommand::class,
        ChooseAgentSettingsCommand::class,
        OpenTerminalQuestionCommand::class,
        EndTerminalQuestionCommand::class,
        AskAboutTerminalMenuCommand::class,
        ChooseTerminalMenuLineCommand::class,
        FinishTerminalMenuCommand::class,
        ForgetTerminalMenuCommand::class,
    ],
    states: [TerminalChatState::class, ClosingWordsState::class, LostMonitorsState::class],
    tools: [MoveMachineAgentTool::class],
    pages: [ConnectionMenu::class, ProjectFilesMenu::class, ProfileMenu::class],
    extensions: [
        TerminalAccountWait::class,
        TerminalAgentRunner::class,
        TerminalStartDriver::class,
        HeadlessStartDriver::class,
        MachineStartDriver::class,
        ContinuationPagePart::class,
        OldFolderServiceNotice::class,
        TerminalProjectAgents::class,
        TerminalWorkingProject::class,
        TerminalWaitingStartsNews::class,
        TerminalOwnCopy::class,
        MachineKeptCopies::class,
        TerminalFolderReader::class,
        TerminalFolderShell::class,
        TerminalChatNotice::class,
        TypedChoice::class,
        UnattendedRunProcesses::class,
        DisconnectedMenu::class,
        JournalOfflineMenu::class,
        LeftoverLoginsMenu::class,
        MachineConfirmationMenu::class,
        MachineConnectMenu::class,
        MachineHomeMenu::class,
        MachineLimitMenu::class,
        MachineUpdatesMenu::class,
        MachineWindowMenu::class,
        RenewClientMenu::class,
        DriverSessionsMenu::class,
        RunningConversationsMenu::class,
        SwitchKeyMenu::class,
        UpdatesMenu::class,
        WaitingForOwnerMenu::class,
        ClientFilesFile::class,
        DriversFile::class,
        LoginFilesFile::class,
        SkipFlagsFile::class,
        EndQuietTerminalRun::class,
        EndOverdueFirstStarts::class,
        ResumeMachineMoves::class,
        MoveMachineChatMenuExtension::class,
        CopyTerminalCommandChatMenuExtension::class,
        TerminalChatFolders::class,
        TerminalChatMachines::class,
        TerminalMachineWork::class,
        TerminalWorkerFiles::class,
        MachineCopySource::class,
        TemporarySizeGauge::class,
        AgentPriorityGauge::class,
        ChatFolderSizeGauge::class,
        ChatFolderStorage::class,
        MachineCacheStorage::class,
        MachineDisks::class,
        PressedMenuMark::class,
        TerminalMenu::class,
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
                MachinesDomain::class,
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
            AgentRestarted::class => [AskRestartedStart::class],
            DriverRunEnded::class => [DisconnectChatOfEndedRun::class],
            AgentUpdated::class => [SignalSettingsChange::class],
            AgentSwitched::class => [EndProgramOfOtherProvider::class, SignalSettingsChange::class],
            AgentAccountChosen::class => [FollowChosenAccount::class, SignalSettingsChange::class],
            AgentAbilitiesSwitched::class => [SignalSettingsChange::class],
            AgentCompactWindowTaken::class => [SignalSettingsChange::class],
            AgentInheritedSizeChanged::class => [SignalSettingsChange::class],
            HookCalled::class => [FollowTerminalQuestion::class, NoteRefusedTool::class],
            ProjectLinkFolderUnlinked::class => [ForgetStartsOfUnlinkedProject::class],
            AgentStopRequested::class => [StopWaitingStart::class],
            InboxArchived::class => [EndFirstStartsOfClosedChat::class],
            InboxDeleted::class => [EndFirstStartsOfClosedChat::class],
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
            SettingDeclaration::switch(
                TerminalUpdateOffer::SETTING,
                __('terminals.settings.updates_by_themselves.label'),
                __('terminals.settings.updates_by_themselves.description'),
                SettingGroup::System,
                isOnByDefault: true,
            ),
            SettingDeclaration::number(
                TerminalMenu::KEPT,
                __('terminals.settings.menus_kept.label'),
                __('terminals.settings.menus_kept.description'),
                TerminalMenu::KEPT_DEFAULT,
                __('terminals.settings.menus_kept.unit'),
            ),
        ];
    }

    #[Override]
    public function navigation(): Navigation
    {
        return Navigation::none();
    }
}
