<?php

declare(strict_types=1);

namespace Domain\Core\Agents;

use App\Engine\Domains\Attributes\Registers;
use App\Engine\Domains\Contracts\Domain;
use App\Engine\Domains\DependencyDeclaration;
use App\Engine\Domains\Navigation;
use App\Engine\Domains\NavigationItem;
use App\Engine\Domains\NavigationSection;
use App\Engine\Drivers\Accounts\Events\AccountCreated;
use App\Engine\Drivers\Accounts\Events\AccountDeleted;
use App\Engine\Drivers\Accounts\Events\AccountRenewed;
use App\Engine\Drivers\Accounts\Events\AccountSignInRefused;
use App\Engine\Drivers\Accounts\Events\AccountUpdated;
use App\Engine\Drivers\CleanUp\Events\AgentCopyMeasured;
use App\Engine\Drivers\Contracts\StartPreparationEvent;
use App\Engine\Drivers\DisposableAgents\DisposableAgentSettings;
use App\Engine\Drivers\Events\AgentContainerStarted;
use App\Engine\Health\Events\HealthAlertShown;
use App\Engine\RequestLog\Queries\Events\SlowQueryFound;
use App\Engine\Sessions\CompactionWindowReader;
use App\Engine\Sessions\Events\DriverImageBuildFailed;
use App\Engine\Sessions\Events\DriverRunCutOff;
use App\Engine\Sessions\Events\DriverRunEnded;
use App\Engine\Sessions\Events\DriverRunModelReported;
use App\Engine\Sessions\Events\DriverRunStopRequested;
use App\Engine\Sessions\Events\HookCalled;
use App\Engine\Sessions\Events\TurnsHeldBack;
use App\Engine\Settings\Enums\SettingGroup;
use App\Engine\Settings\SettingDeclaration;
use App\Engine\Shell\Events\BackgroundProcessEnded;
use App\Engine\Shell\Events\ProcessLineMeasured;
use App\Engine\Shell\Events\ShellClassificationCreated;
use App\Engine\SystemLog\Events\SystemLogFailureRecorded;
use App\Enums\Icon;
use App\Events\ActorRetired;
use Domain\Core\Agents\Commands\AnswerWaitingMessages\AnswerWaitingMessagesCommand;
use Domain\Core\Agents\Commands\AssignAgent\AssignAgentCommand;
use Domain\Core\Agents\Commands\AwaitProcess\AwaitProcessCommand;
use Domain\Core\Agents\Commands\CleanUpAgent\CleanUpAgentCommand;
use Domain\Core\Agents\Commands\CleanUpFreeAgents\CleanUpFreeAgentsCommand;
use Domain\Core\Agents\Commands\CompleteBrief\CompleteBriefCommand;
use Domain\Core\Agents\Commands\ConfirmAccount\ConfirmAccountCommand;
use Domain\Core\Agents\Commands\CreateAgent\CreateAgentCommand;
use Domain\Core\Agents\Commands\DeleteAgent\DeleteAgentCommand;
use Domain\Core\Agents\Commands\DismissAgent\DismissAgentCommand;
use Domain\Core\Agents\Commands\EndRecordShareWithAgent\EndRecordShareWithAgentCommand;
use Domain\Core\Agents\Commands\FailLateStart\FailLateStartCommand;
use Domain\Core\Agents\Commands\ForceAgentCleanUp\ForceAgentCleanUpCommand;
use Domain\Core\Agents\Commands\GoOnAfterStop\GoOnAfterStopCommand;
use Domain\Core\Agents\Commands\GrantGoal\GrantGoalCommand;
use Domain\Core\Agents\Commands\HandOutGoals\HandOutGoalsCommand;
use Domain\Core\Agents\Commands\HandOverRecordToAgent\HandOverRecordToAgentCommand;
use Domain\Core\Agents\Commands\HoldAgentNotice\HoldAgentNoticeCommand;
use Domain\Core\Agents\Commands\InterruptQuietAgent\InterruptQuietAgentCommand;
use Domain\Core\Agents\Commands\LinkAgentToRecord\LinkAgentToRecordCommand;
use Domain\Core\Agents\Commands\MoveAgentsToAccount\MoveAgentsToAccountCommand;
use Domain\Core\Agents\Commands\MoveBusyTurn\MoveBusyTurnCommand;
use Domain\Core\Agents\Commands\NoteBriefPause\NoteBriefPauseCommand;
use Domain\Core\Agents\Commands\NoteCameBack\NoteCameBackCommand;
use Domain\Core\Agents\Commands\NoteDropOut\NoteDropOutCommand;
use Domain\Core\Agents\Commands\NoteFreeGoal\NoteFreeGoalCommand;
use Domain\Core\Agents\Commands\NoteStoppedWith\NoteStoppedWithCommand;
use Domain\Core\Agents\Commands\NoteUntakenNews\NoteUntakenNewsCommand;
use Domain\Core\Agents\Commands\NoticeProcessLine\NoticeProcessLineCommand;
use Domain\Core\Agents\Commands\ObserveNativeAgent\ObserveNativeAgentCommand;
use Domain\Core\Agents\Commands\ReadShownMessages\ReadShownMessagesCommand;
use Domain\Core\Agents\Commands\ReceiveInstruction\ReceiveInstructionCommand;
use Domain\Core\Agents\Commands\RecordAgentBranch\RecordAgentBranchCommand;
use Domain\Core\Agents\Commands\RecordAgentModel\RecordAgentModelCommand;
use Domain\Core\Agents\Commands\RecordAgentStart\RecordAgentStartCommand;
use Domain\Core\Agents\Commands\RecordCopyLag\RecordCopyLagCommand;
use Domain\Core\Agents\Commands\RecordCopySize\RecordCopySizeCommand;
use Domain\Core\Agents\Commands\RecordTurnDelivery\RecordTurnDeliveryCommand;
use Domain\Core\Agents\Commands\RecordUsedChoice\RecordUsedChoiceCommand;
use Domain\Core\Agents\Commands\RecordUsedCompactWindow\RecordUsedCompactWindowCommand;
use Domain\Core\Agents\Commands\RecordWorkMessage\RecordWorkMessageCommand;
use Domain\Core\Agents\Commands\ReportStoppedWork\ReportStoppedWorkCommand;
use Domain\Core\Agents\Commands\RestartDroppedAgent\RestartDroppedAgentCommand;
use Domain\Core\Agents\Commands\ResumeTurnDelivery\ResumeTurnDeliveryCommand;
use Domain\Core\Agents\Commands\ResumeWaitingDelivery\ResumeWaitingDeliveryCommand;
use Domain\Core\Agents\Commands\RetireAgent\RetireAgentCommand;
use Domain\Core\Agents\Commands\ReturnToAccount\ReturnToAccountCommand;
use Domain\Core\Agents\Commands\ShareRecordWithAgent\ShareRecordWithAgentCommand;
use Domain\Core\Agents\Commands\StartAgent\StartAgentCommand;
use Domain\Core\Agents\Commands\StartWithNotice\StartWithNoticeCommand;
use Domain\Core\Agents\Commands\StopAgent\StopAgentCommand;
use Domain\Core\Agents\Commands\StopAgentProcesses\StopAgentProcessesCommand;
use Domain\Core\Agents\Commands\StopStartedAgents\StopStartedAgentsCommand;
use Domain\Core\Agents\Commands\SwitchAgentAbilities\SwitchAgentAbilitiesCommand;
use Domain\Core\Agents\Commands\SwitchAgentAccount\SwitchAgentAccountCommand;
use Domain\Core\Agents\Commands\TakeChosenAccount\TakeChosenAccountCommand;
use Domain\Core\Agents\Commands\TellOfAgentWithoutRoom\TellOfAgentWithoutRoomCommand;
use Domain\Core\Agents\Commands\TellOfGivenUpAgent\TellOfGivenUpAgentCommand;
use Domain\Core\Agents\Commands\TryRestartAgain\TryRestartAgainCommand;
use Domain\Core\Agents\Commands\UpdateAgent\UpdateAgentCommand;
use Domain\Core\Agents\Commands\WithdrawAgentNotice\WithdrawAgentNoticeCommand;
use Domain\Core\Agents\Commands\WriteShownText\WriteShownTextCommand;
use Domain\Core\Agents\Events\GoalDecided;
use Domain\Core\Agents\Http\AgentCommandGuard;
use Domain\Core\Agents\Http\AgentRequestActor;
use Domain\Core\Agents\Http\Extensions\StopAgentSpotlight;
use Domain\Core\Agents\Http\Menus\AccountMenu;
use Domain\Core\Agents\Http\Menus\StartedAgentMenu;
use Domain\Core\Agents\Http\Pages\AccountShowPage;
use Domain\Core\Agents\Http\Pages\AccountSignInPage;
use Domain\Core\Agents\Http\Pages\AccountsIndexPage;
use Domain\Core\Agents\Http\Pages\AgentCopiesPage;
use Domain\Core\Agents\Http\Pages\AgentShowPage;
use Domain\Core\Agents\Http\Pages\AgentsIndexPage;
use Domain\Core\Agents\Http\Pages\Setups\AccountsSetupPage;
use Domain\Core\Agents\Instructions\AgentNamePlaceholder;
use Domain\Core\Agents\Instructions\AgentReferencePlaceholder;
use Domain\Core\Agents\Jobs\DoneAgentRetirement;
use Domain\Core\Agents\Jobs\EndLateStarts;
use Domain\Core\Agents\Jobs\FailEachLostStart;
use Domain\Core\Agents\Jobs\FinishedAgentFileCleanup;
use Domain\Core\Agents\Jobs\FinishedAgentStateCleanup;
use Domain\Core\Agents\Jobs\InterruptQuietAgents;
use Domain\Core\Agents\Jobs\LeftReadingCommandCleanup;
use Domain\Core\Agents\Jobs\NotifyWorkProgress;
use Domain\Core\Agents\Jobs\RemoveFolderOfDeletedAccount;
use Domain\Core\Agents\Jobs\RestartDueAgents;
use Domain\Core\Agents\Jobs\ResumeCutOffTurns;
use Domain\Core\Agents\Jobs\SendSlowQuerySummary;
use Domain\Core\Agents\Jobs\StartForHeldNotices;
use Domain\Core\Agents\Jobs\WakeEndedWaits;
use Domain\Core\Agents\Listeners\AddReadChatToRun;
use Domain\Core\Agents\Listeners\CloseFinishedWork;
use Domain\Core\Agents\Listeners\EndNativeAgent;
use Domain\Core\Agents\Listeners\FailStartsOfUnbuiltImage;
use Domain\Core\Agents\Listeners\FinishAbandonedStart;
use Domain\Core\Agents\Listeners\FinishStartAtFirstTool;
use Domain\Core\Agents\Listeners\FollowCutOffTurn;
use Domain\Core\Agents\Listeners\FollowDroppedOutRun;
use Domain\Core\Agents\Listeners\ForgetClosingText;
use Domain\Core\Agents\Listeners\ForgetRetiredAgent;
use Domain\Core\Agents\Listeners\ForgetStoppedText;
use Domain\Core\Agents\Listeners\KeepRefusedText;
use Domain\Core\Agents\Listeners\KeepStoppedText;
use Domain\Core\Agents\Listeners\KeepTextBeforeMessage;
use Domain\Core\Agents\Listeners\KeepTextBeforePrompt;
use Domain\Core\Agents\Listeners\MoveAgentsWithoutAccount;
use Domain\Core\Agents\Listeners\NoticeHealthAlert;
use Domain\Core\Agents\Listeners\NoticeJournalError;
use Domain\Core\Agents\Listeners\NoticeProcessLine;
use Domain\Core\Agents\Listeners\NoticeSlowQuery;
use Domain\Core\Agents\Listeners\ObserveNativeAgent;
use Domain\Core\Agents\Listeners\ReachStartOfDriver;
use Domain\Core\Agents\Listeners\RecordAssignmentMessage;
use Domain\Core\Agents\Listeners\RecordCopySize;
use Domain\Core\Agents\Listeners\RecordNativeAgentMessage;
use Domain\Core\Agents\Listeners\RecordReceivedInstruction;
use Domain\Core\Agents\Listeners\RecordRunModel;
use Domain\Core\Agents\Listeners\RecordUsageReport;
use Domain\Core\Agents\Listeners\RenewQuestionedCards;
use Domain\Core\Agents\Listeners\ReplyAfterCommandsEnded;
use Domain\Core\Agents\Listeners\ReplyAfterPreparation;
use Domain\Core\Agents\Listeners\SettleGoalsAtTurnEnd;
use Domain\Core\Agents\Listeners\ShowHeldBackStarts;
use Domain\Core\Agents\Listeners\StopStartedAgentsWithTurn;
use Domain\Core\Agents\Listeners\SwitchAgentsOffRefusedAccount;
use Domain\Core\Agents\Listeners\WatchForFirstAnswer;
use Domain\Core\Agents\Listeners\WatchGrantedGoal;
use Domain\Core\Agents\Listeners\WithdrawRepeatedText;
use Domain\Core\Agents\Mcp\Tools\AwaitProcessTool;
use Domain\Core\Agents\Mcp\Tools\CleanUpAgentTool;
use Domain\Core\Agents\Mcp\Tools\CreateAgentTool;
use Domain\Core\Agents\Mcp\Tools\CreateManyMessagesTool;
use Domain\Core\Agents\Mcp\Tools\DeleteAgentTool;
use Domain\Core\Agents\Mcp\Tools\DeleteAgentWorkTool;
use Domain\Core\Agents\Mcp\Tools\IndexAgentsTool;
use Domain\Core\Agents\Mcp\Tools\ReadOverviewTool;
use Domain\Core\Agents\Mcp\Tools\StopAgentProcessesTool;
use Domain\Core\Agents\Mcp\Tools\UpdateAgentTool;
use Domain\Core\Agents\Messages\AssignmentAnswer;
use Domain\Core\Agents\Messages\OutsiderTurnLimit;
use Domain\Core\Agents\Messages\TakenInTurn;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Models\TurnDelivery;
use Domain\Core\Agents\Overview\AssignedWorkSection;
use Domain\Core\Agents\Overview\AwaitedAnswerSection;
use Domain\Core\Agents\Overview\ConversationOverviewSection;
use Domain\Core\Agents\Overview\GoalOverviewSection;
use Domain\Core\Agents\Overview\JournalOverviewSection;
use Domain\Core\Agents\Overview\LastSaidSection;
use Domain\Core\Agents\Overview\PlainLanguageSection;
use Domain\Core\Agents\Overview\StartedAgentSection;
use Domain\Core\Agents\Overview\StoppedAgentSection;
use Domain\Core\Agents\States\AgentsRootState;
use Domain\Core\Agents\States\ClassifyCommandsState;
use Domain\Core\Agents\States\ElsewhereMessagesState;
use Domain\Core\Agents\States\GivenWorkState;
use Domain\Core\Agents\States\GoalDirectionState;
use Domain\Core\Agents\States\HeldNoticesState;
use Domain\Core\Agents\States\JournalErrorsState;
use Domain\Core\Agents\States\LoadedToolsState;
use Domain\Core\Agents\States\LostCopyState;
use Domain\Core\Agents\States\MessagesState;
use Domain\Core\Agents\States\NoStartsState;
use Domain\Core\Agents\States\ProcessLineState;
use Domain\Core\Agents\States\PublishedTextState;
use Domain\Core\Agents\States\ReadOverviewState;
use Domain\Core\Agents\States\ReplyDuringTurnState;
use Domain\Core\Agents\States\ReplyToMessageState;
use Domain\Core\Agents\States\ScriptPromptState;
use Domain\Core\Agents\States\ShellLineState;
use Domain\Core\Agents\States\SilentAgentsState;
use Domain\Core\Agents\States\StoppedWorkState;
use Domain\Core\Agents\States\StopTurnState;
use Domain\Core\Agents\States\TurnMessagesState;
use Domain\Core\Agents\States\UnreadReportState;
use Domain\Core\Agents\States\UntakenNewsState;
use Domain\Core\Agents\States\WaitingState;
use Domain\Core\Agents\States\WorkReportsState;
use Domain\Core\Agents\Support\AgentDriverSource;
use Domain\Core\Agents\Support\AgentLine;
use Domain\Core\Agents\Support\AgentLines;
use Domain\Core\Agents\Support\AgentPresence;
use Domain\Core\Agents\Support\AgentReceiverSource;
use Domain\Core\Agents\Support\AgentRunWork;
use Domain\Core\Agents\Support\AgentUsers;
use Domain\Core\Agents\Support\AgentWriterMarks;
use Domain\Core\Agents\Support\AwaitedMessageSource;
use Domain\Core\Agents\Support\AgentCopyStorage;
use Domain\Core\Agents\Support\CopySizeGauge;
use Domain\Core\Agents\Support\HeldGoalWork;
use Domain\Core\Agents\Support\NativeAgentRunner;
use Domain\Core\Agents\Support\NativeParticipantSource;
use Domain\Core\Agents\Support\ServerStartDriver;
use Domain\Core\Agents\Support\SpentAgents;
use Domain\Core\Agents\Support\UnansweredMessageSource;
use Domain\Core\Agents\Turns\FirstWordsReceiver;
use Domain\Core\Inboxes\Events\MessageCreated;
use Domain\Core\Inboxes\Events\MessageRead;
use Domain\Core\Inboxes\Events\MessageReopened;
use Domain\Core\Inboxes\Events\MessageRepeated;
use Domain\Core\Inboxes\InboxesDomain;
use Override;

/**
 * The Agents domain: the named, numbered profiles of actors.
 */
#[Registers(
    models: ['agent' => Agent::class],
    commands: [
        AssignAgentCommand::class,
        CompleteBriefCommand::class,
        DismissAgentCommand::class,
        StopAgentCommand::class,
        CleanUpAgentCommand::class,
        ForceAgentCleanUpCommand::class,
        RetireAgentCommand::class,
        ObserveNativeAgentCommand::class,
        RecordAgentBranchCommand::class,
        RecordAgentModelCommand::class,
        NoteUntakenNewsCommand::class,
        RecordCopyLagCommand::class,
        RecordCopySizeCommand::class,
        CleanUpFreeAgentsCommand::class,
        CreateAgentCommand::class,
        StartAgentCommand::class,
        UpdateAgentCommand::class,
        SwitchAgentAbilitiesCommand::class,
        DeleteAgentCommand::class,
        InterruptQuietAgentCommand::class,
        MoveAgentsToAccountCommand::class,
        SwitchAgentAccountCommand::class,
        TakeChosenAccountCommand::class,
        StopStartedAgentsCommand::class,
        NoteStoppedWithCommand::class,
        GoOnAfterStopCommand::class,
        ConfirmAccountCommand::class,
        ReturnToAccountCommand::class,
        HoldAgentNoticeCommand::class,
        StartWithNoticeCommand::class,
        LinkAgentToRecordCommand::class,
        ShareRecordWithAgentCommand::class,
        HandOverRecordToAgentCommand::class,
        EndRecordShareWithAgentCommand::class,
        WithdrawAgentNoticeCommand::class,
        RecordAgentStartCommand::class,
        FailLateStartCommand::class,
        RecordWorkMessageCommand::class,
        RecordTurnDeliveryCommand::class,
        RecordUsedChoiceCommand::class,
        MoveBusyTurnCommand::class,
        RecordUsedCompactWindowCommand::class,
        ReadShownMessagesCommand::class,
        ReceiveInstructionCommand::class,
        ReportStoppedWorkCommand::class,
        ResumeTurnDeliveryCommand::class,
        ResumeWaitingDeliveryCommand::class,
        AnswerWaitingMessagesCommand::class,
        WriteShownTextCommand::class,
        AwaitProcessCommand::class,
        StopAgentProcessesCommand::class,
        NoticeProcessLineCommand::class,
        NoteDropOutCommand::class,
        NoteCameBackCommand::class,
        RestartDroppedAgentCommand::class,
        TryRestartAgainCommand::class,
        TellOfGivenUpAgentCommand::class,
        GrantGoalCommand::class,
        HandOutGoalsCommand::class,
        NoteBriefPauseCommand::class,
        NoteFreeGoalCommand::class,
        TellOfAgentWithoutRoomCommand::class,
    ],
    tools: [
        IndexAgentsTool::class,
        CreateAgentTool::class,
        UpdateAgentTool::class,
        DeleteAgentTool::class,
        DeleteAgentWorkTool::class,
        CleanUpAgentTool::class,
        ReadOverviewTool::class,
        AwaitProcessTool::class,
        StopAgentProcessesTool::class,
        CreateManyMessagesTool::class,
    ],
    states: [
        AgentsRootState::class,
        MessagesState::class,
        GivenWorkState::class,
        GoalDirectionState::class,
        WorkReportsState::class,
        UnreadReportState::class,
        TurnMessagesState::class,
        ElsewhereMessagesState::class,
        ReplyToMessageState::class,
        ReplyDuringTurnState::class,
        PublishedTextState::class,
        ReadOverviewState::class,
        LoadedToolsState::class,
        LostCopyState::class,
        NoStartsState::class,
        JournalErrorsState::class,
        HeldNoticesState::class,
        UntakenNewsState::class,
        ScriptPromptState::class,
        SilentAgentsState::class,
        StopTurnState::class,
        StoppedWorkState::class,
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
        StopAgentSpotlight::class,
        AgentLines::class,
        SpentAgents::class,
        TurnDelivery::class,
        InterruptQuietAgents::class,
        DoneAgentRetirement::class,
        LeftReadingCommandCleanup::class,
        FinishedAgentFileCleanup::class,
        FinishedAgentStateCleanup::class,
        NotifyWorkProgress::class,
        SendSlowQuerySummary::class,
        FailEachLostStart::class,
        EndLateStarts::class,
        WakeEndedWaits::class,
        StartForHeldNotices::class,
        RemoveFolderOfDeletedAccount::class,
        ResumeCutOffTurns::class,
        RestartDueAgents::class,
        UnansweredMessageSource::class,
        HeldGoalWork::class,
        AssignedWorkSection::class,
        PlainLanguageSection::class,
        StartedAgentSection::class,
        StoppedAgentSection::class,
        ConversationOverviewSection::class,
        GoalOverviewSection::class,
        LastSaidSection::class,
        AwaitedAnswerSection::class,
        AwaitedMessageSource::class,
        JournalOverviewSection::class,
        AgentDriverSource::class,
        AgentRunWork::class,
        CopySizeGauge::class,
        AgentCopyStorage::class,
        AgentRequestActor::class,
        AgentNamePlaceholder::class,
        AgentReferencePlaceholder::class,
        InboxSubject::class,
        AccountMenu::class,
        StartedAgentMenu::class,
        FirstWordsReceiver::class,
        AssignmentAnswer::class,
        TakenInTurn::class,
        NativeParticipantSource::class,
        AgentPresence::class,
        AgentLine::class,
        NativeAgentRunner::class,
        ServerStartDriver::class,
        AgentUsers::class,
        AgentCommandGuard::class,
        AgentReceiverSource::class,
        AgentWriterMarks::class,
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
            AccountCreated::class => [MoveAgentsWithoutAccount::class],
            AccountUpdated::class => [MoveAgentsWithoutAccount::class],
            AccountRenewed::class => [MoveAgentsWithoutAccount::class],
            AccountDeleted::class => [MoveAgentsWithoutAccount::class],
            AccountSignInRefused::class => [SwitchAgentsOffRefusedAccount::class],
            ActorRetired::class => [ForgetRetiredAgent::class],
            BackgroundProcessEnded::class => [ReplyAfterCommandsEnded::class],
            ProcessLineMeasured::class => [NoticeProcessLine::class],
            AgentCopyMeasured::class => [RecordCopySize::class],
            AgentContainerStarted::class => [ReachStartOfDriver::class],
            StartPreparationEvent::class => [ReplyAfterPreparation::class],
            DriverImageBuildFailed::class => [FailStartsOfUnbuiltImage::class],
            TurnsHeldBack::class => [ShowHeldBackStarts::class],
            HookCalled::class => [
                ObserveNativeAgent::class,
                RecordUsageReport::class,
                FinishStartAtFirstTool::class,
                WatchForFirstAnswer::class,
                ForgetClosingText::class,
                KeepRefusedText::class,
                KeepTextBeforePrompt::class,
                RecordNativeAgentMessage::class,
                FollowDroppedOutRun::class,
                SettleGoalsAtTurnEnd::class,
            ],
            DriverRunEnded::class => [
                EndNativeAgent::class,
                ForgetStoppedText::class,
                FinishAbandonedStart::class,
                CloseFinishedWork::class,
                FollowDroppedOutRun::class,
                SettleGoalsAtTurnEnd::class,
            ],
            GoalDecided::class => [WatchGrantedGoal::class],
            MessageRead::class => [RecordReceivedInstruction::class, AddReadChatToRun::class],
            MessageReopened::class => [AddReadChatToRun::class],
            MessageCreated::class => [RecordAssignmentMessage::class, KeepTextBeforeMessage::class],
            MessageRepeated::class => [WithdrawRepeatedText::class],
            DriverRunStopRequested::class => [KeepStoppedText::class, StopStartedAgentsWithTurn::class],
            DriverRunCutOff::class => [FollowCutOffTurn::class],
            DriverRunModelReported::class => [RecordRunModel::class],
            HealthAlertShown::class => [NoticeHealthAlert::class],
            ShellClassificationCreated::class => [RenewQuestionedCards::class],
            SlowQueryFound::class => [NoticeSlowQuery::class],
            SystemLogFailureRecorded::class => [NoticeJournalError::class],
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
                SilentAgentsState::SILENT_AFTER_MINUTES,
                __('agents.settings.silent_after.label'),
                __('agents.settings.silent_after.description'),
                10,
                __('agents.settings.silent_after.unit'),
            ),
            SettingDeclaration::number(
                DoneAgentRetirement::QUIET_MINUTES,
                __('agents.settings.retire_after.label'),
                __('agents.settings.retire_after.description'),
                60,
                __('agents.settings.retire_after.unit'),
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
                OutsiderTurnLimit::TURNS_PER_HOUR_LIMIT,
                __('agents.settings.outsider_turns.label'),
                __('agents.settings.outsider_turns.description'),
                OutsiderTurnLimit::DEFAULT_TURN_LIMIT,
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
                words: [__('agents.navigation.words')],
            ),
            new NavigationItem(
                'accounts.index',
                __('agents.navigation.label.accounts'),
                Icon::Accounts,
                section: NavigationSection::Main,
                position: 30,
                words: [__('agents.navigation.accounts_words')],
            ),
        );
    }
}
