<?php

declare(strict_types=1);

namespace Domain\Core\Agents;

use App\Drivers\KeptDriverLauncher;
use App\Engine\Domains\Attributes\Registers;
use App\Engine\Domains\Contracts\Domain;
use App\Engine\Domains\DependencyDeclaration;
use App\Engine\Domains\Navigation;
use App\Engine\Domains\NavigationItem;
use App\Engine\Domains\NavigationSection;
use App\Engine\Drivers\Accounts\Events\AccountEvent;
use App\Engine\Drivers\CleanUp\Events\AgentCopyMeasured;
use App\Engine\Drivers\Contracts\StartPreparationEvent;
use App\Engine\Drivers\DisposableAgents\DisposableAgentSettings;
use App\Engine\Drivers\Events\AgentContainerStarted;
use App\Engine\Presence\Jobs\SetStaleActorsOffline;
use App\Engine\Records\Events\RecordShared;
use App\Engine\Records\Events\RecordTransferred;
use App\Engine\Sessions\CompactionWindowReader;
use App\Engine\Sessions\Events\DriverImageBuildFailed;
use App\Engine\Sessions\Events\DriverRunCutOff;
use App\Engine\Sessions\Events\DriverRunEnded;
use App\Engine\Sessions\Events\DriverRunStopRequested;
use App\Engine\Sessions\Events\HookCalled;
use App\Engine\Settings\Enums\SettingGroup;
use App\Engine\Settings\SettingDeclaration;
use App\Engine\Shell\Events\BackgroundProcessEnded;
use App\Engine\Shell\Events\ProcessLineMeasured;
use App\Enums\Icon;
use Domain\Core\Agents\Commands\AnswerWaitingMessages\AnswerWaitingMessagesCommand;
use Domain\Core\Agents\Commands\AssignSubagent\AssignSubagentCommand;
use Domain\Core\Agents\Commands\AwaitProcess\AwaitProcessCommand;
use Domain\Core\Agents\Commands\CleanUpFreeSubagents\CleanUpFreeSubagentsCommand;
use Domain\Core\Agents\Commands\CleanUpSubagent\CleanUpSubagentCommand;
use Domain\Core\Agents\Commands\CreateAgent\CreateAgentCommand;
use Domain\Core\Agents\Commands\DeleteAgent\DeleteAgentCommand;
use Domain\Core\Agents\Commands\DismissSubagent\DismissSubagentCommand;
use Domain\Core\Agents\Commands\ForceSubagentCleanUp\ForceSubagentCleanUpCommand;
use Domain\Core\Agents\Commands\HoldAgentNotice\HoldAgentNoticeCommand;
use Domain\Core\Agents\Commands\InterruptQuietSubagent\InterruptQuietSubagentCommand;
use Domain\Core\Agents\Commands\LinkAgentToRecord\LinkAgentToRecordCommand;
use Domain\Core\Agents\Commands\MoveAgentsToAccount\MoveAgentsToAccountCommand;
use Domain\Core\Agents\Commands\NoticeProcessLine\NoticeProcessLineCommand;
use Domain\Core\Agents\Commands\ObserveNativeSubagent\ObserveNativeSubagentCommand;
use Domain\Core\Agents\Commands\ReadShownMessages\ReadShownMessagesCommand;
use Domain\Core\Agents\Commands\ReceiveInstruction\ReceiveInstructionCommand;
use Domain\Core\Agents\Commands\RecordAgentBranch\RecordAgentBranchCommand;
use Domain\Core\Agents\Commands\RecordAgentStart\RecordAgentStartCommand;
use Domain\Core\Agents\Commands\RecordCopyLag\RecordCopyLagCommand;
use Domain\Core\Agents\Commands\RecordCopySize\RecordCopySizeCommand;
use Domain\Core\Agents\Commands\RecordSubagentMessage\RecordSubagentMessageCommand;
use Domain\Core\Agents\Commands\RecordTurnDelivery\RecordTurnDeliveryCommand;
use Domain\Core\Agents\Commands\RecordUsedChoice\RecordUsedChoiceCommand;
use Domain\Core\Agents\Commands\ReportStoppedWork\ReportStoppedWorkCommand;
use Domain\Core\Agents\Commands\ResumeTurnDelivery\ResumeTurnDeliveryCommand;
use Domain\Core\Agents\Commands\RetireSubagent\RetireSubagentCommand;
use Domain\Core\Agents\Commands\StartConversation\StartConversationCommand;
use Domain\Core\Agents\Commands\StartWithNotice\StartWithNoticeCommand;
use Domain\Core\Agents\Commands\StopAgentProcesses\StopAgentProcessesCommand;
use Domain\Core\Agents\Commands\SwitchAgentAccount\SwitchAgentAccountCommand;
use Domain\Core\Agents\Commands\UpdateAgent\UpdateAgentCommand;
use Domain\Core\Agents\Commands\WithdrawAgentNotice\WithdrawAgentNoticeCommand;
use Domain\Core\Agents\Commands\WriteShownText\WriteShownTextCommand;
use Domain\Core\Agents\Http\AgentCommandGuard;
use Domain\Core\Agents\Http\AgentRequestActor;
use Domain\Core\Agents\Http\Menus\AccountMenu;
use Domain\Core\Agents\Http\Menus\SubagentMenu;
use Domain\Core\Agents\Http\Pages\AccountShowPage;
use Domain\Core\Agents\Http\Pages\AccountSignInPage;
use Domain\Core\Agents\Http\Pages\AccountsIndexPage;
use Domain\Core\Agents\Http\Pages\AgentCopiesPage;
use Domain\Core\Agents\Http\Pages\AgentShowPage;
use Domain\Core\Agents\Http\Pages\AgentsIndexPage;
use Domain\Core\Agents\Http\Pages\Setups\AccountsSetupPage;
use Domain\Core\Agents\Instructions\AgentNamePlaceholder;
use Domain\Core\Agents\Instructions\AgentReferencePlaceholder;
use Domain\Core\Agents\Jobs\DoneSubagentRetirement;
use Domain\Core\Agents\Jobs\FailEachLostStart;
use Domain\Core\Agents\Jobs\FinishedAgentFileCleanup;
use Domain\Core\Agents\Jobs\FinishedAgentStateCleanup;
use Domain\Core\Agents\Jobs\InterruptQuietSubagents;
use Domain\Core\Agents\Jobs\NotifySubagentProgress;
use Domain\Core\Agents\Jobs\RemoveFolderOfDeletedAccount;
use Domain\Core\Agents\Jobs\ResumeCutOffTurns;
use Domain\Core\Agents\Listeners\AddReadChatToRun;
use Domain\Core\Agents\Listeners\CloseFinishedWork;
use Domain\Core\Agents\Listeners\EndNativeSubagent;
use Domain\Core\Agents\Listeners\FailStartsOfUnbuiltImage;
use Domain\Core\Agents\Listeners\FinishAbandonedStart;
use Domain\Core\Agents\Listeners\FinishStartAtFirstTool;
use Domain\Core\Agents\Listeners\FollowCutOffTurn;
use Domain\Core\Agents\Listeners\ForgetClosingText;
use Domain\Core\Agents\Listeners\ForgetStoppedText;
use Domain\Core\Agents\Listeners\KeepRefusedText;
use Domain\Core\Agents\Listeners\KeepStoppedText;
use Domain\Core\Agents\Listeners\KeepTextBeforePrompt;
use Domain\Core\Agents\Listeners\MoveAgentsWithoutAccount;
use Domain\Core\Agents\Listeners\NoticeProcessLine;
use Domain\Core\Agents\Listeners\NoticeSharedRecord;
use Domain\Core\Agents\Listeners\ObserveNativeSubagent;
use Domain\Core\Agents\Listeners\ReachStartOfDriver;
use Domain\Core\Agents\Listeners\RecordAssignmentMessage;
use Domain\Core\Agents\Listeners\RecordCopySize;
use Domain\Core\Agents\Listeners\RecordNativeSubagentMessage;
use Domain\Core\Agents\Listeners\RecordReceivedInstruction;
use Domain\Core\Agents\Listeners\RecordUsageReport;
use Domain\Core\Agents\Listeners\ReplyAfterCommandsEnded;
use Domain\Core\Agents\Listeners\ReplyAfterPreparation;
use Domain\Core\Agents\Listeners\RestoreStatesOfReader;
use Domain\Core\Agents\Mcp\Tools\AwaitProcessTool;
use Domain\Core\Agents\Mcp\Tools\CleanUpSubagentTool;
use Domain\Core\Agents\Mcp\Tools\CreateAgentTool;
use Domain\Core\Agents\Mcp\Tools\CreateManyMessagesTool;
use Domain\Core\Agents\Mcp\Tools\DeleteAgentTool;
use Domain\Core\Agents\Mcp\Tools\IndexAgentsTool;
use Domain\Core\Agents\Mcp\Tools\ReadOverviewTool;
use Domain\Core\Agents\Mcp\Tools\StopAgentProcessesTool;
use Domain\Core\Agents\Mcp\Tools\UpdateAgentTool;
use Domain\Core\Agents\Messages\AssignmentAnswer;
use Domain\Core\Agents\Messages\OutsiderTurnLimit;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Models\TurnDelivery;
use Domain\Core\Agents\Overview\JournalOverviewSection;
use Domain\Core\Agents\States\AgentsRootState;
use Domain\Core\Agents\States\ClassifyCommandsState;
use Domain\Core\Agents\States\ElsewhereMessagesState;
use Domain\Core\Agents\States\HeldNoticesState;
use Domain\Core\Agents\States\LoadedToolsState;
use Domain\Core\Agents\States\LostCopyState;
use Domain\Core\Agents\States\MessagesState;
use Domain\Core\Agents\States\ProcessLineState;
use Domain\Core\Agents\States\PublishedTextState;
use Domain\Core\Agents\States\ReadOverviewState;
use Domain\Core\Agents\States\ReplyDuringTurnState;
use Domain\Core\Agents\States\ReplyToMessageState;
use Domain\Core\Agents\States\ScriptPromptState;
use Domain\Core\Agents\States\ShellLineState;
use Domain\Core\Agents\States\StopTurnState;
use Domain\Core\Agents\States\SubagentNoticeState;
use Domain\Core\Agents\States\SubagentResultState;
use Domain\Core\Agents\States\SubagentState;
use Domain\Core\Agents\States\TurnMessagesState;
use Domain\Core\Agents\States\WaitingState;
use Domain\Core\Agents\Support\AgentDriverSource;
use Domain\Core\Agents\Support\AgentReceiverSource;
use Domain\Core\Agents\Support\AgentRunWork;
use Domain\Core\Agents\Support\AgentSubagents;
use Domain\Core\Agents\Support\AgentUsers;
use Domain\Core\Agents\Support\CopySizeGauge;
use Domain\Core\Agents\Support\NativeAgentRunner;
use Domain\Core\Agents\Support\NativeParticipantSource;
use Domain\Core\Agents\Turns\FirstWordsReceiver;
use Domain\Core\Inboxes\Events\MessageCreated;
use Domain\Core\Inboxes\Events\MessageRead;
use Domain\Core\Inboxes\Events\MessageReopened;
use Domain\Core\Inboxes\InboxesDomain;
use Override;

/**
 * The Agents domain: the named, numbered profiles of actors.
 */
#[Registers(
    models: ['agent' => Agent::class],
    commands: [
        AssignSubagentCommand::class,
        DismissSubagentCommand::class,
        CleanUpSubagentCommand::class,
        ForceSubagentCleanUpCommand::class,
        RetireSubagentCommand::class,
        ObserveNativeSubagentCommand::class,
        RecordAgentBranchCommand::class,
        RecordCopyLagCommand::class,
        RecordCopySizeCommand::class,
        CleanUpFreeSubagentsCommand::class,
        CreateAgentCommand::class,
        StartConversationCommand::class,
        UpdateAgentCommand::class,
        DeleteAgentCommand::class,
        InterruptQuietSubagentCommand::class,
        MoveAgentsToAccountCommand::class,
        SwitchAgentAccountCommand::class,
        HoldAgentNoticeCommand::class,
        StartWithNoticeCommand::class,
        LinkAgentToRecordCommand::class,
        WithdrawAgentNoticeCommand::class,
        RecordAgentStartCommand::class,
        RecordSubagentMessageCommand::class,
        RecordTurnDeliveryCommand::class,
        RecordUsedChoiceCommand::class,
        ReadShownMessagesCommand::class,
        ReceiveInstructionCommand::class,
        ReportStoppedWorkCommand::class,
        ResumeTurnDeliveryCommand::class,
        AnswerWaitingMessagesCommand::class,
        WriteShownTextCommand::class,
        AwaitProcessCommand::class,
        StopAgentProcessesCommand::class,
        NoticeProcessLineCommand::class,
    ],
    tools: [
        IndexAgentsTool::class,
        CreateAgentTool::class,
        UpdateAgentTool::class,
        DeleteAgentTool::class,
        CleanUpSubagentTool::class,
        ReadOverviewTool::class,
        AwaitProcessTool::class,
        StopAgentProcessesTool::class,
        CreateManyMessagesTool::class,
    ],
    states: [
        AgentsRootState::class,
        MessagesState::class,
        SubagentState::class,
        SubagentResultState::class,
        TurnMessagesState::class,
        ElsewhereMessagesState::class,
        ReplyToMessageState::class,
        ReplyDuringTurnState::class,
        PublishedTextState::class,
        ReadOverviewState::class,
        LoadedToolsState::class,
        LostCopyState::class,
        HeldNoticesState::class,
        ScriptPromptState::class,
        SubagentNoticeState::class,
        StopTurnState::class,
        ShellLineState::class,
        ClassifyCommandsState::class,
        WaitingState::class,
        ProcessLineState::class,
    ],
    pages: [
        AgentsIndexPage::class,
        AgentCopiesPage::class,
        AgentShowPage::class,
        AccountsIndexPage::class,
        AccountSignInPage::class,
        AccountShowPage::class,
        AccountsSetupPage::class,
    ],
    extensions: [
        TurnDelivery::class,
        InterruptQuietSubagents::class,
        DoneSubagentRetirement::class,
        FinishedAgentFileCleanup::class,
        FinishedAgentStateCleanup::class,
        NotifySubagentProgress::class,
        FailEachLostStart::class,
        RemoveFolderOfDeletedAccount::class,
        ResumeCutOffTurns::class,
        JournalOverviewSection::class,
        AgentDriverSource::class,
        AgentRunWork::class,
        CopySizeGauge::class,
        AgentRequestActor::class,
        AgentNamePlaceholder::class,
        AgentReferencePlaceholder::class,
        InboxSubject::class,
        AccountMenu::class,
        SubagentMenu::class,
        FirstWordsReceiver::class,
        AssignmentAnswer::class,
        NativeParticipantSource::class,
        AgentSubagents::class,
        NativeAgentRunner::class,
        AgentUsers::class,
        AgentCommandGuard::class,
        AgentReceiverSource::class,
    ],
)]
final readonly class AgentsDomain implements Domain
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function title(): string
    {
        return __('agents.domain.title');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function description(): string
    {
        return __('agents.domain.description');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function dependencies(): DependencyDeclaration
    {
        return new DependencyDeclaration(
            required: [InboxesDomain::class],
        );
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function listeners(): array
    {
        return [
            AccountEvent::class => [MoveAgentsWithoutAccount::class],
            BackgroundProcessEnded::class => [ReplyAfterCommandsEnded::class],
            ProcessLineMeasured::class => [NoticeProcessLine::class],
            AgentCopyMeasured::class => [RecordCopySize::class],
            AgentContainerStarted::class => [ReachStartOfDriver::class],
            StartPreparationEvent::class => [ReplyAfterPreparation::class],
            DriverImageBuildFailed::class => [FailStartsOfUnbuiltImage::class],
            HookCalled::class => [
                ObserveNativeSubagent::class,
                RecordUsageReport::class,
                FinishStartAtFirstTool::class,
                ForgetClosingText::class,
                KeepRefusedText::class,
                KeepTextBeforePrompt::class,
                RecordNativeSubagentMessage::class,
            ],
            DriverRunEnded::class => [
                EndNativeSubagent::class,
                ForgetStoppedText::class,
                FinishAbandonedStart::class,
                CloseFinishedWork::class,
            ],
            MessageRead::class => [RecordReceivedInstruction::class, AddReadChatToRun::class],
            MessageReopened::class => [AddReadChatToRun::class],
            MessageCreated::class => [RestoreStatesOfReader::class, RecordAssignmentMessage::class],
            DriverRunStopRequested::class => [KeepStoppedText::class],
            DriverRunCutOff::class => [FollowCutOffTurn::class],
            RecordShared::class => [NoticeSharedRecord::class],
            RecordTransferred::class => [NoticeSharedRecord::class],
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function migrations(): string
    {
        return dirname(__DIR__).'/database/migrations';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function routes(): array
    {
        return [];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function settings(): array
    {
        return [
            SettingDeclaration::number(
                TurnDelivery::KEPT,
                __('agents.settings.deliveries_kept.label'),
                __('agents.settings.deliveries_kept.description'),
                TurnDelivery::KEPT_DEFAULT,
                __('agents.settings.deliveries_kept.unit'),
            ),
            SettingDeclaration::number(
                SetStaleActorsOffline::OFFLINE_AFTER_MINUTES,
                __('agents.settings.offline_after.label'),
                __('agents.settings.offline_after.description'),
                15,
                __('agents.settings.offline_after.unit'),
            ),
            SettingDeclaration::number(
                SubagentNoticeState::SILENT_AFTER_MINUTES,
                __('agents.settings.silent_after.label'),
                __('agents.settings.silent_after.description'),
                10,
                __('agents.settings.silent_after.unit'),
            ),
            SettingDeclaration::number(
                DoneSubagentRetirement::QUIET_MINUTES,
                __('agents.settings.retire_after.label'),
                __('agents.settings.retire_after.description'),
                60,
                __('agents.settings.retire_after.unit'),
            ),
            SettingDeclaration::number(
                KeptDriverLauncher::OPEN_MINUTES,
                __('agents.settings.open_minutes.label'),
                __('agents.settings.open_minutes.description'),
                15,
                __('agents.settings.open_minutes.unit'),
            ),
            SettingDeclaration::number(
                ShellLineState::TOOL_USES_BEFORE_CLASSIFYING,
                __('agents.settings.label'),
                __('agents.settings.description'),
                5,
                __('agents.settings.unit'),
            ),
            SettingDeclaration::switch(
                ScriptPromptState::ENABLED,
                __('agents.settings.asks_about_own_scripts.label'),
                __('agents.settings.asks_about_own_scripts.description'),
                SettingGroup::Domain,
                isOnByDefault: true,
            ),
            SettingDeclaration::number(
                ScriptPromptState::LINES,
                __('agents.settings.own_script_lines.label'),
                __('agents.settings.own_script_lines.description'),
                10,
                __('agents.settings.own_script_lines.unit'),
            ),
            SettingDeclaration::number(
                ReplyDuringTurnState::TOOL_USES_BEFORE_REPLYING,
                __('agents.settings.reply_within.label'),
                __('agents.settings.reply_within.description'),
                10,
                __('agents.settings.reply_within.unit'),
            ),
            SettingDeclaration::number(
                OutsiderTurnLimit::TURNS_PER_HOUR,
                __('agents.settings.outsider_turns.label'),
                __('agents.settings.outsider_turns.description'),
                OutsiderTurnLimit::DEFAULT_TURNS,
                __('agents.settings.outsider_turns.unit'),
            ),
            SettingDeclaration::number(
                CompactionWindowReader::TOKENS,
                __('agents.settings.headless_context.label'),
                __('agents.settings.headless_context.description'),
                CompactionWindowReader::DEFAULT_TOKENS,
                __('agents.settings.headless_context.unit'),
            ),
            ...DisposableAgentSettings::declarations(),
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function navigation(): Navigation
    {
        return Navigation::of(
            new NavigationItem(
                'agents.index',
                __('agents.navigation.label.agents'),
                Icon::Agents,
                section: NavigationSection::Main,
                position: 20,
            ),
            new NavigationItem(
                'accounts.index',
                __('agents.navigation.label.accounts'),
                Icon::Accounts,
                section: NavigationSection::Main,
                position: 30,
            ),
        );
    }
}
