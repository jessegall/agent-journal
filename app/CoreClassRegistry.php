<?php

declare(strict_types=1);

namespace App;

use App\Drivers\AgentImageBuilder;
use App\Drivers\DisposableAgent;
use App\Engine\Actors\Commands\AddUser\AddUserCommand;
use App\Engine\Actors\Commands\ChangeUserRole\ChangeUserRoleCommand;
use App\Engine\Actors\Commands\ConfirmTwoStep\ConfirmTwoStepCommand;
use App\Engine\Actors\Commands\CreateFirstUser\CreateFirstUserCommand;
use App\Engine\Actors\Commands\DeleteUser\DeleteUserCommand;
use App\Engine\Actors\Commands\JoinAsUser\JoinAsUserCommand;
use App\Engine\Bus\Command;
use App\Engine\Docker\DockerClient;
use App\Engine\Domains\Attributes\Registers;
use App\Engine\Domains\NavigationOrder;
use App\Engine\DomainSwitches\Commands\AnnounceReloadedDomains\AnnounceReloadedDomainsCommand;
use App\Engine\DomainSwitches\Commands\UpdateDomainSwitch\UpdateDomainSwitchCommand;
use App\Engine\DomainSwitches\Commands\UpdateExtensionSwitch\UpdateExtensionSwitchCommand;
use App\Engine\Drivers\Accounts\Commands\CancelAccountLogin\CancelAccountLoginCommand;
use App\Engine\Drivers\Accounts\Commands\CreateLocalAccount\CreateLocalAccountCommand;
use App\Engine\Drivers\Accounts\Commands\DeleteAccount\DeleteAccountCommand;
use App\Engine\Drivers\Accounts\Commands\FinishAccountLogin\FinishAccountLoginCommand;
use App\Engine\Drivers\Accounts\Commands\RecordAccountUsage\RecordAccountUsageCommand;
use App\Engine\Drivers\Accounts\Commands\RecordProviderBusy\RecordProviderBusyCommand;
use App\Engine\Drivers\Accounts\Commands\RecordRefusedSignIn\RecordRefusedSignInCommand;
use App\Engine\Drivers\Accounts\Commands\RecordUsageLimits\RecordUsageLimitsCommand;
use App\Engine\Drivers\Accounts\Commands\ShareAccount\ShareAccountCommand;
use App\Engine\Drivers\Accounts\Commands\ShowAccountLoginChallenge\ShowAccountLoginChallengeCommand;
use App\Engine\Drivers\Accounts\Commands\ShowAccountLoginWait\ShowAccountLoginWaitCommand;
use App\Engine\Drivers\Accounts\Commands\StartAccountLogin\StartAccountLoginCommand;
use App\Engine\Drivers\Accounts\Commands\SubmitAccountLoginCode\SubmitAccountLoginCodeCommand;
use App\Engine\Drivers\Accounts\Commands\UpdateAccount\UpdateAccountCommand;
use App\Engine\Extensions\Commands\DeleteExtensionData\DeleteExtensionDataCommand;
use App\Engine\Extensions\Commands\DeleteKeptData\DeleteKeptDataCommand;
use App\Engine\Extensions\Commands\EndExtensionLookup\EndExtensionLookupCommand;
use App\Engine\Extensions\Commands\FetchExtension\FetchExtensionCommand;
use App\Engine\Extensions\Commands\FetchExtensionUpdate\FetchExtensionUpdateCommand;
use App\Engine\Extensions\Commands\HandOverExtensionFiles\HandOverExtensionFilesCommand;
use App\Engine\Extensions\Commands\HandOverExtensionRemoval\HandOverExtensionRemovalCommand;
use App\Engine\Extensions\Commands\InstallExtension\InstallExtensionCommand;
use App\Engine\Extensions\Commands\KeepExtensionData\KeepExtensionDataCommand;
use App\Engine\Extensions\Commands\KeepExtensionTables\KeepExtensionTablesCommand;
use App\Engine\Extensions\Commands\KeepExtensionVersion\KeepExtensionVersionCommand;
use App\Engine\Extensions\Commands\LookForNewVersion\LookForNewVersionCommand;
use App\Engine\Extensions\Commands\NoteNewestVersion\NoteNewestVersionCommand;
use App\Engine\Extensions\Commands\NoteUnreachableRepository\NoteUnreachableRepositoryCommand;
use App\Engine\Extensions\Commands\StopExtensionInstall\StopExtensionInstallCommand;
use App\Engine\Extensions\Commands\StopExtensionLookup\StopExtensionLookupCommand;
use App\Engine\Extensions\Commands\UninstallExtension\UninstallExtensionCommand;
use App\Engine\Extensions\Jobs\LookForDueVersion;
use App\Engine\Extensions\Jobs\ResumeExtensionChange;
use App\Engine\Extensions\Models\ExtensionVersion;
use App\Engine\Files\Jobs\TemporaryFolderCleaner;
use App\Engine\Health\Commands\IgnoreHealthAlert\IgnoreHealthAlertCommand;
use App\Engine\Health\Commands\RecordAgentActivity\RecordAgentActivityCommand;
use App\Engine\Health\Commands\RecordHealth\RecordHealthCommand;
use App\Engine\Health\Commands\ResumeHealthAlert\ResumeHealthAlertCommand;
use App\Engine\Health\Contracts\HealthGauge;
use App\Engine\Health\Gauges\AgentStepGauge;
use App\Engine\Health\Gauges\BlockedGauge;
use App\Engine\Health\Gauges\CommandWaitGauge;
use App\Engine\Health\Gauges\DatabaseSizeGauge;
use App\Engine\Health\Gauges\DockerPriorityGauge;
use App\Engine\Health\Gauges\EarlierAgentImageGauge;
use App\Engine\Health\Gauges\FailedJobGauge;
use App\Engine\Health\Gauges\LeftCommandGauge;
use App\Engine\Health\Gauges\MemoryGauge;
use App\Engine\Health\Gauges\PageGauge;
use App\Engine\Health\Gauges\ProcessorGauge;
use App\Engine\Health\Gauges\QueueGauge;
use App\Engine\Health\Gauges\SecondJournalGauge;
use App\Engine\Health\Gauges\ServiceMemoryGauge;
use App\Engine\Health\Gauges\SetAsideHookGauge;
use App\Engine\Health\Gauges\StoppedServiceGauge;
use App\Engine\Health\Gauges\TerminalHookGauge;
use App\Engine\Health\Gauges\TerminalRequestGauge;
use App\Engine\Health\HealthMeter;
use App\Engine\Health\Models\HealthAlert;
use App\Engine\Help\HelpSearchSource;
use App\Engine\Instructions\InstructionFileSource;
use App\Engine\Instructions\Placeholders\ContainerPlaceholder;
use App\Engine\Instructions\Placeholders\JournalToolsPlaceholder;
use App\Engine\Machine\Commands\ApplyResources\ApplyResourcesCommand;
use App\Engine\Presence\Commands\MarkActorOffline\MarkActorOfflineCommand;
use App\Engine\Presence\Commands\RecordActorPresence\RecordActorPresenceCommand;
use App\Engine\Presence\Commands\UpdateStaleActorPresences\UpdateStaleActorPresencesCommand;
use App\Engine\Projects\Commands\DeleteScratchVolume\DeleteScratchVolumeCommand;
use App\Engine\Projects\Commands\ReserveScratchVolume\ReserveScratchVolumeCommand;
use App\Engine\Publishing\Commands\ComparePublication\ComparePublicationCommand;
use App\Engine\Publishing\Commands\CreatePublicationVersion\CreatePublicationVersionCommand;
use App\Engine\Publishing\Commands\CreateRemovedText\CreateRemovedTextCommand;
use App\Engine\Publishing\Commands\PublishAgentFiles\PublishAgentFilesCommand;
use App\Engine\Publishing\Commands\UpdateAgentPublication\UpdateAgentPublicationCommand;
use App\Engine\Records\Commands\CreateLink\CreateLinkCommand;
use App\Engine\Records\Commands\DeleteLink\DeleteLinkCommand;
use App\Engine\Records\Commands\EndRecordShare\EndRecordShareCommand;
use App\Engine\Records\Commands\HandOverRecord\HandOverRecordCommand;
use App\Engine\Records\Commands\HandOverRecordsOf\HandOverRecordsOfCommand;
use App\Engine\Records\Commands\ShareRecord\ShareRecordCommand;
use App\Engine\Records\Commands\ShareRecordWithOnly\ShareRecordWithOnlyCommand;
use App\Engine\Records\Commands\TransferRecord\TransferRecordCommand;
use App\Engine\RequestLog\Commands\RecordServedRequest\RecordServedRequestCommand;
use App\Engine\RequestLog\Models\RequestLogEntry;
use App\Engine\Sessions\Commands\AddRunSubjects\AddRunSubjectsCommand;
use App\Engine\Sessions\Commands\CloseWorkScope\CloseWorkScopeCommand;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Commands\CutOffDriverRun\CutOffDriverRunCommand;
use App\Engine\Sessions\Commands\EndDriverRun\EndDriverRunCommand;
use App\Engine\Sessions\Commands\ForgetAgentSessions\ForgetAgentSessionsCommand;
use App\Engine\Sessions\Commands\ForgetRunSubjects\ForgetRunSubjectsCommand;
use App\Engine\Sessions\Commands\HandleHookEvents\HandleHookEventsCommand;
use App\Engine\Sessions\Commands\LeaveCutOffRun\LeaveCutOffRunCommand;
use App\Engine\Sessions\Commands\LoseAgentSession\LoseAgentSessionCommand;
use App\Engine\Sessions\Commands\MoveAgentSession\MoveAgentSessionCommand;
use App\Engine\Sessions\Commands\OpenObservedRun\OpenObservedRunCommand;
use App\Engine\Sessions\Commands\ReceiveHookCall\ReceiveHookCallCommand;
use App\Engine\Sessions\Commands\RecordAgentSession\RecordAgentSessionCommand;
use App\Engine\Sessions\Commands\RecordDriverImage\RecordDriverImageCommand;
use App\Engine\Sessions\Commands\RecordFileChanges\RecordFileChangesCommand;
use App\Engine\Sessions\Commands\RecordHookCall\RecordHookCallCommand;
use App\Engine\Sessions\Commands\RecordHookCalls\RecordHookCallsCommand;
use App\Engine\Sessions\Commands\RecordToolFailure\RecordToolFailureCommand;
use App\Engine\Sessions\Commands\RecordToolRefusal\RecordToolRefusalCommand;
use App\Engine\Sessions\Commands\ReportRunModel\ReportRunModelCommand;
use App\Engine\Sessions\Commands\ReuseRunToken\ReuseRunTokenCommand;
use App\Engine\Sessions\Commands\StartFreshSession\StartFreshSessionCommand;
use App\Engine\Sessions\Commands\StopDriverRun\StopDriverRunCommand;
use App\Engine\Sessions\HookWorkerKeeper;
use App\Engine\Sessions\ImageStorage;
use App\Engine\Sessions\Models\DriverRunFileChange;
use App\Engine\Sessions\Models\DriverRunHookCall;
use App\Engine\Sessions\Models\DriverRunSubject;
use App\Engine\Sessions\Overview\ImageCommandsSection;
use App\Engine\Sessions\PreviousImageStorage;
use App\Engine\Settings\Commands\ResetSetting\ResetSettingCommand;
use App\Engine\Settings\Commands\ResetSettings\ResetSettingsCommand;
use App\Engine\Settings\Commands\UpdateSetting\UpdateSettingCommand;
use App\Engine\Setups\Commands\RecordSetupProgress\RecordSetupProgressCommand;
use App\Engine\Sharing\Commands\DropAbandonedReviews\DropAbandonedReviewsCommand;
use App\Engine\Sharing\Commands\EndSharedLink\EndSharedLinkCommand;
use App\Engine\Sharing\Commands\EndTunnelSharedLinks\EndTunnelSharedLinksCommand;
use App\Engine\Sharing\Commands\ForgetShareSecret\ForgetShareSecretCommand;
use App\Engine\Sharing\Commands\IssueSharedLink\IssueSharedLinkCommand;
use App\Engine\Sharing\Commands\KeepSharedCopy\KeepSharedCopyCommand;
use App\Engine\Sharing\Commands\PauseSharedLinkLease\PauseSharedLinkLeaseCommand;
use App\Engine\Sharing\Commands\RenewSharedLinkLease\RenewSharedLinkLeaseCommand;
use App\Engine\Sharing\Commands\SweepSharedLinks\SweepSharedLinksCommand;
use App\Engine\Sharing\Commands\UpdateSharedLink\UpdateSharedLinkCommand;
use App\Engine\Sharing\Jobs\SweepSharedCopies;
use App\Engine\Sharing\Jobs\SweepSharedLinks;
use App\Engine\Sharing\SharedLinkLeaseKeeper;
use App\Engine\Shell\Commands\CreateBackgroundProcess\CreateBackgroundProcessCommand;
use App\Engine\Shell\Commands\CreateJournalProcess\CreateJournalProcessCommand;
use App\Engine\Shell\Commands\CreateNativeProcess\CreateNativeProcessCommand;
use App\Engine\Shell\Commands\EndUnstartedProcess\EndUnstartedProcessCommand;
use App\Engine\Shell\Commands\FillProcessLine\FillProcessLineCommand;
use App\Engine\Shell\Commands\FinishProcess\FinishProcessCommand;
use App\Engine\Shell\Commands\FinishShellCall\FinishShellCallCommand;
use App\Engine\Shell\Commands\FixProcessFiles\FixProcessFilesCommand;
use App\Engine\Shell\Commands\HoldProcess\HoldProcessCommand;
use App\Engine\Shell\Commands\KeepProcess\KeepProcessCommand;
use App\Engine\Shell\Commands\LearnShellClassification\LearnShellClassificationCommand;
use App\Engine\Shell\Commands\MeasureProcessLine\MeasureProcessLineCommand;
use App\Engine\Shell\Commands\MoveProcessToBackground\MoveProcessToBackgroundCommand;
use App\Engine\Shell\Commands\PruneProcesses\PruneProcessesCommand;
use App\Engine\Shell\Commands\RecordFailedStop\RecordFailedStopCommand;
use App\Engine\Shell\Commands\RecordProcessWait\RecordProcessWaitCommand;
use App\Engine\Shell\Commands\RecordShellSegmentRuns\RecordShellSegmentRunsCommand;
use App\Engine\Shell\Commands\RecordShellSegments\RecordShellSegmentsCommand;
use App\Engine\Shell\Commands\RecordShellSegmentSignal\RecordShellSegmentSignalCommand;
use App\Engine\Shell\Commands\RecordSilentProcess\RecordSilentProcessCommand;
use App\Engine\Shell\Commands\RequestProcessReview\RequestProcessReviewCommand;
use App\Engine\Shell\Commands\RestartProcess\RestartProcessCommand;
use App\Engine\Shell\Commands\ShowProcessEnd\ShowProcessEndCommand;
use App\Engine\Shell\Commands\StopIdleProcess\StopIdleProcessCommand;
use App\Engine\Shell\Commands\StopProcess\StopProcessCommand;
use App\Engine\Shell\Commands\UpdateProcess\UpdateProcessCommand;
use App\Engine\Shell\Models\Process;
use App\Engine\Shell\Models\ProcessSubject;
use App\Engine\Shell\Overview\ProcessOverviewSection;
use App\Engine\States\Commands\ClearStates\ClearStatesCommand;
use App\Engine\States\Commands\KeepGivenText\KeepGivenTextCommand;
use App\Engine\States\Commands\ListenEvent\ListenEventCommand;
use App\Engine\States\Commands\ListenHook\ListenHookCommand;
use App\Engine\States\Commands\ListenHooks\ListenHooksCommand;
use App\Engine\States\Commands\MarkToolCardsStale\MarkToolCardsStaleCommand;
use App\Engine\States\Commands\PushRootStates\PushRootStatesCommand;
use App\Engine\States\Commands\RenewToolCard\RenewToolCardCommand;
use App\Engine\States\Commands\RestoreRootStates\RestoreRootStatesCommand;
use App\Engine\States\GivenTextState;
use App\Engine\States\Jobs\RenewStaleCards;
use App\Engine\States\ToolLinesState;
use App\Engine\Storage\Commands\AnnounceStorageChange\AnnounceStorageChangeCommand;
use App\Engine\Storage\Commands\ClearStorage\ClearStorageCommand;
use App\Engine\Storage\Gauges\DiskSpaceGauge;
use App\Engine\Storage\Jobs\MeasureStorage;
use App\Engine\Storage\Sources\BuildCacheStorage;
use App\Engine\Storage\Sources\DatabaseDumpStorage;
use App\Engine\Storage\Sources\DatabaseStorage;
use App\Engine\Storage\Sources\ServerDisk;
use App\Engine\SystemLog\Commands\RecordSystemLogEntry\RecordSystemLogEntryCommand;
use App\Engine\SystemLog\Models\SystemLogEntry;
use App\Engine\Texts\TextFilesMount;
use App\Engine\Triggers\BeforeCommand;
use App\Engine\Triggers\BeforeFileWrite;
use App\Engine\Triggers\BeforeJournalTool;
use App\Engine\Triggers\BeforeMcpTool;
use App\Engine\Triggers\Hooks\NativeStartedHook;
use App\Engine\Triggers\Hooks\NativeStoppedHook;
use App\Engine\Triggers\Hooks\PromptSubmittedHook;
use App\Engine\Triggers\Hooks\SessionEndedHook;
use App\Engine\Triggers\Hooks\SessionResumedHook;
use App\Engine\Triggers\Hooks\SessionStartedHook;
use App\Engine\Triggers\Hooks\StopRequestedHook;
use App\Engine\Triggers\Hooks\ToolFinishedHook;
use App\Engine\Triggers\Hooks\ToolRequestedHook;
use App\Engine\Triggers\MessageShown;
use App\Engine\Triggers\MessageWord;
use App\Engine\Updates\Commands\CancelDockerMemory\CancelDockerMemoryCommand;
use App\Engine\Updates\Commands\NotifyUpdateChange\NotifyUpdateChangeCommand;
use App\Engine\Updates\Commands\RequestDockerMemory\RequestDockerMemoryCommand;
use App\Engine\Updates\Commands\RequestFactoryReset\RequestFactoryResetCommand;
use App\Engine\Updates\Commands\RequestUninstall\RequestUninstallCommand;
use App\Engine\Updates\Commands\RequestUpdate\RequestUpdateCommand;
use App\Engine\Updates\Commands\RestartDocker\RestartDockerCommand;
use App\Http\Menus\CodeBlockMenu;
use App\Http\Menus\ExtensionMenu;
use App\Http\Menus\HelpMenuExtension;
use App\Http\Menus\ListGroupMenu;
use App\Http\Menus\PageMenu;
use App\Http\Menus\PanelMenu;
use App\Http\Menus\RecordMenu;
use App\Http\Menus\RecordShareMenuExtension;
use App\Http\Menus\SetupMenu;
use App\Http\Menus\TextMenu;
use App\Http\Pages\Help\HelpGuidePage;
use App\Http\Pages\Help\HelpHomePage;
use App\Http\Pages\Help\HelpJournalPage;
use App\Http\Pages\Help\HelpSubjectPage;
use App\Http\Pages\Help\HelpToolPage;
use App\Http\Pages\Help\HelpToolsPage;
use App\Http\Pages\Login\AppCodeChallengePage;
use App\Http\Pages\Login\BackupCodeChallengePage;
use App\Http\Pages\Login\LoginPage;
use App\Http\Pages\PageObject;
use App\Http\Pages\Settings\AppearanceSettingsPage;
use App\Http\Pages\Settings\DeveloperSettingsPage;
use App\Http\Pages\Settings\DomainSettingsPage;
use App\Http\Pages\Settings\ExtensionSettingsPage;
use App\Http\Pages\Settings\ExtensionsSettingsPage;
use App\Http\Pages\Settings\ExtensionVersionSettingsPage;
use App\Http\Pages\Settings\HealthMeasurePage;
use App\Http\Pages\Settings\HealthSettingsPage;
use App\Http\Pages\Settings\ProcessesSettingsPage;
use App\Http\Pages\Settings\ProcessOutputPage;
use App\Http\Pages\Settings\RequestLogEntryPage;
use App\Http\Pages\Settings\RequestLogSettingsPage;
use App\Http\Pages\Settings\ResourcesSettingsPage;
use App\Http\Pages\Settings\ServiceLogPage;
use App\Http\Pages\Settings\ServicesSettingsPage;
use App\Http\Pages\Settings\SettingsPage;
use App\Http\Pages\Settings\StorageSettingsPage;
use App\Http\Pages\Settings\SystemLogEntryPage;
use App\Http\Pages\Settings\SystemLogSettingsPage;
use App\Http\Pages\Setups\FirstAccount\BackupCodesSetupPage;
use App\Http\Pages\Setups\FirstAccount\CodeSetupPage;
use App\Http\Pages\Setups\FirstAccount\DoneSetupPage;
use App\Http\Pages\Setups\FirstAccount\EmailSetupPage;
use App\Http\Pages\Setups\FirstAccount\ExtraSecuritySetupPage;
use App\Http\Pages\Setups\FirstAccount\NameSetupPage;
use App\Http\Pages\Setups\FirstAccount\PasswordSetupPage;
use App\Http\Pages\Setups\FirstAccount\ScanSetupPage;
use App\Http\Pages\Setups\FirstAccount\WelcomeSetupPage;
use App\Http\Pages\Setups\Join\JoinPage;
use App\Http\Pages\Users\UsersPage;
use App\Http\Support\PublicPageShareSection;
use App\Http\Support\RecordOwnerReaderExtension;
use App\Http\Support\RecordSharePageGuard;
use App\Http\TerminalMenus\Files\CopiesFolderFile;
use App\Http\TerminalMenus\Files\TerminalTextsFile;
use App\Http\TerminalMenus\Offline\DockerAccessMenu;
use App\Http\TerminalMenus\Offline\ExistingInstallMenu;
use App\Http\TerminalMenus\Offline\FailureMenu;
use App\Http\TerminalMenus\Offline\FolderInUseMenu;
use App\Http\TerminalMenus\Offline\InstallClusterMenu;
use App\Http\TerminalMenus\Offline\InstallClusterProgressMenu;
use App\Http\TerminalMenus\Offline\InstallDockerMenu;
use App\Http\TerminalMenus\Offline\InstallDomainCheckMenu;
use App\Http\TerminalMenus\Offline\InstallDomainMenu;
use App\Http\TerminalMenus\Offline\InstallFailureMenu;
use App\Http\TerminalMenus\Offline\InstallGuideMenu;
use App\Http\TerminalMenus\Offline\InstallLocationMenu;
use App\Http\TerminalMenus\Offline\InstallMenu;
use App\Http\TerminalMenus\Offline\InstallPermissionMenu;
use App\Http\TerminalMenus\Offline\InstallProgressMenu;
use App\Http\TerminalMenus\Offline\InstallReachMenu;
use App\Http\TerminalMenus\Offline\InstallReadyMenu;
use App\Http\TerminalMenus\Offline\InstallRequirementsMenu;
use App\Http\TerminalMenus\Offline\InstallReviewMenu;
use App\Http\TerminalMenus\Offline\InstallSharingMenu;
use App\Http\TerminalMenus\Offline\InstallWhereMenu;
use App\Http\TerminalMenus\Offline\OpenPageMenu;
use App\Http\TerminalMenus\Offline\ReplaceInstallMenu;
use App\Http\TerminalMenus\Offline\StartDockerMenu;
use App\Http\TerminalMenus\Offline\StartOverMenu;
use App\Http\TerminalMenus\Offline\UnfinishedInstallMenu;
use App\Http\TerminalMenus\Offline\WaitForDockerMenu;
use App\Http\TerminalMenus\TerminalMenu;
use App\Mcp\Tools\ConfirmTool;
use App\Mcp\Tools\CreateLinkTool;
use App\Mcp\Tools\DeleteLinkTool;
use App\Mcp\Tools\EndRecordShareTool;
use App\Mcp\Tools\IndexProcessesTool;
use App\Mcp\Tools\IndexSystemLogTool;
use App\Mcp\Tools\LearnShellClassificationTool;
use App\Mcp\Tools\ReadHelpTool;
use App\Mcp\Tools\ReadProcessTool;
use App\Mcp\Tools\ReadStopTool;
use App\Mcp\Tools\ReadSystemLogTool;
use App\Mcp\Tools\ReadToolDescriptionTool;
use App\Mcp\Tools\ResetSettingTool;
use App\Mcp\Tools\SearchTool;
use App\Mcp\Tools\ShareRecordTool;
use App\Mcp\Tools\StartProcessTool;
use App\Mcp\Tools\StopProcessTool;
use App\Mcp\Tools\TransferRecordTool;
use App\Mcp\Tools\UpdateProcessTool;
use App\Mcp\Tools\UpdateSettingTool;
use Laravel\Mcp\Server\Tool;

/**
 * Names the classes the journal has itself, whichever domains run.
 */
#[Registers(
    models: [
        'process' => Process::class,
        'health-alert' => HealthAlert::class,
    ],
    commands: self::COMMANDS,
    tools: self::TOOLS,
    states: [ToolLinesState::class, GivenTextState::class],
    pages: self::PAGES,
    extensions: [
        ...self::MENUS,
        ...self::TERMINAL_MENUS,
        NavigationOrder::class,
        SharedLinkLeaseKeeper::class,
        PublicPageShareSection::class,
        CopiesFolderFile::class,
        TerminalTextsFile::class,
        InstructionFileSource::class,
        ContainerPlaceholder::class,
        JournalToolsPlaceholder::class,
        TextFilesMount::class,
        HelpSearchSource::class,
        ProcessOverviewSection::class,
        ImageCommandsSection::class,
        ...self::PRUNABLE,
        RecordSharePageGuard::class,
        RecordOwnerReaderExtension::class,
        HealthMeter::class,
        HookWorkerKeeper::class,
        ...self::HEALTH_GAUGES,
        TemporaryFolderCleaner::class,
        SweepSharedCopies::class,
        SweepSharedLinks::class,
        ResumeExtensionChange::class,
        LookForDueVersion::class,
        RenewStaleCards::class,
        AgentImageBuilder::class,
        DisposableAgent::class,
        DockerClient::class,
        MeasureStorage::class,
        BuildCacheStorage::class,
        ImageStorage::class,
        PreviousImageStorage::class,
        DatabaseStorage::class,
        DatabaseDumpStorage::class,
        ServerDisk::class,
        MessageWord::class,
        MessageShown::class,
        BeforeJournalTool::class,
        BeforeMcpTool::class,
        BeforeCommand::class,
        BeforeFileWrite::class,
        SessionStartedHook::class,
        SessionResumedHook::class,
        SessionEndedHook::class,
        PromptSubmittedHook::class,
        ToolRequestedHook::class,
        ToolFinishedHook::class,
        StopRequestedHook::class,
        NativeStartedHook::class,
        NativeStoppedHook::class,
    ],
)]
final class CoreClassRegistry
{
    /**
     * The models of the engine of which only the newest rows are kept.
     */
    private const array PRUNABLE = [
        DriverRunHookCall::class,
        ExtensionVersion::class,
        DriverRunFileChange::class,
        DriverRunSubject::class,
        Process::class,
        ProcessSubject::class,
        RequestLogEntry::class,
        SystemLogEntry::class,
    ];

    /**
     * What the journal measures of itself.
     *
     * @var list<class-string<HealthGauge>>
     */
    private const array HEALTH_GAUGES = [
        MemoryGauge::class,
        DockerPriorityGauge::class,
        ProcessorGauge::class,
        DatabaseSizeGauge::class,
        SecondJournalGauge::class,
        StoppedServiceGauge::class,
        EarlierAgentImageGauge::class,
        ServiceMemoryGauge::class,
        PageGauge::class,
        AgentStepGauge::class,
        TerminalHookGauge::class,
        TerminalRequestGauge::class,
        CommandWaitGauge::class,
        BlockedGauge::class,
        QueueGauge::class,
        FailedJobGauge::class,
        LeftCommandGauge::class,
        SetAsideHookGauge::class,
        DiskSpaceGauge::class,
    ];

    /**
     * The commands of the engine's own parts.
     *
     * @var list<class-string<Command>>
     */
    private const array COMMANDS = [
        ClearStorageCommand::class,
        AnnounceStorageChangeCommand::class,
        FetchExtensionCommand::class,
        EndExtensionLookupCommand::class,
        FetchExtensionUpdateCommand::class,
        LookForNewVersionCommand::class,
        NoteNewestVersionCommand::class,
        NoteUnreachableRepositoryCommand::class,
        HandOverExtensionFilesCommand::class,
        KeepExtensionTablesCommand::class,
        InstallExtensionCommand::class,
        UninstallExtensionCommand::class,
        DeleteKeptDataCommand::class,
        HandOverExtensionRemovalCommand::class,
        KeepExtensionDataCommand::class,
        DeleteExtensionDataCommand::class,
        StopExtensionInstallCommand::class,
        StopExtensionLookupCommand::class,
        KeepExtensionVersionCommand::class,
        CreateFirstUserCommand::class,
        ConfirmTwoStepCommand::class,
        AddUserCommand::class,
        ChangeUserRoleCommand::class,
        DeleteUserCommand::class,
        JoinAsUserCommand::class,
        CreateLinkCommand::class,
        RenewSharedLinkLeaseCommand::class,
        PauseSharedLinkLeaseCommand::class,
        KeepSharedCopyCommand::class,
        DropAbandonedReviewsCommand::class,
        UpdateSharedLinkCommand::class,
        IssueSharedLinkCommand::class,
        EndSharedLinkCommand::class,
        EndTunnelSharedLinksCommand::class,
        ForgetShareSecretCommand::class,
        SweepSharedLinksCommand::class,
        DeleteLinkCommand::class,
        ShareRecordCommand::class,
        EndRecordShareCommand::class,
        TransferRecordCommand::class,
        ShareRecordWithOnlyCommand::class,
        HandOverRecordCommand::class,
        HandOverRecordsOfCommand::class,
        RecordAgentSessionCommand::class,
        RecordDriverImageCommand::class,
        ReuseRunTokenCommand::class,
        AddRunSubjectsCommand::class,
        ForgetRunSubjectsCommand::class,
        StartFreshSessionCommand::class,
        ForgetAgentSessionsCommand::class,
        MoveAgentSessionCommand::class,
        LoseAgentSessionCommand::class,
        CreateLocalAccountCommand::class,
        DeleteAccountCommand::class,
        ShareAccountCommand::class,
        UpdateAccountCommand::class,
        RecordAccountUsageCommand::class,
        RecordProviderBusyCommand::class,
        RecordRefusedSignInCommand::class,
        RecordUsageLimitsCommand::class,
        StartAccountLoginCommand::class,
        ShowAccountLoginChallengeCommand::class,
        ShowAccountLoginWaitCommand::class,
        FinishAccountLoginCommand::class,
        SubmitAccountLoginCodeCommand::class,
        CancelAccountLoginCommand::class,
        UpdateSettingCommand::class,
        ApplyResourcesCommand::class,
        RequestDockerMemoryCommand::class,
        CancelDockerMemoryCommand::class,
        RestartDockerCommand::class,
        ResetSettingCommand::class,
        ResetSettingsCommand::class,
        CloseWorkScopeCommand::class,
        OpenObservedRunCommand::class,
        CreateDriverRunCommand::class,
        EndDriverRunCommand::class,
        CutOffDriverRunCommand::class,
        LeaveCutOffRunCommand::class,
        ComparePublicationCommand::class,
        DeleteScratchVolumeCommand::class,
        ReserveScratchVolumeCommand::class,
        CreatePublicationVersionCommand::class,
        CreateRemovedTextCommand::class,
        PublishAgentFilesCommand::class,
        UpdateAgentPublicationCommand::class,
        StopDriverRunCommand::class,
        RecordHookCallCommand::class,
        RecordHookCallsCommand::class,
        HandleHookEventsCommand::class,
        ReceiveHookCallCommand::class,
        RecordFileChangesCommand::class,
        RecordToolFailureCommand::class,
        ReportRunModelCommand::class,
        RecordToolRefusalCommand::class,
        FinishProcessCommand::class,
        FinishShellCallCommand::class,
        FixProcessFilesCommand::class,
        EndUnstartedProcessCommand::class,
        MoveProcessToBackgroundCommand::class,
        PruneProcessesCommand::class,
        CreateBackgroundProcessCommand::class,
        CreateNativeProcessCommand::class,
        CreateJournalProcessCommand::class,
        FillProcessLineCommand::class,
        MeasureProcessLineCommand::class,
        StopIdleProcessCommand::class,
        StopProcessCommand::class,
        UpdateProcessCommand::class,
        RecordSilentProcessCommand::class,
        RequestProcessReviewCommand::class,
        KeepProcessCommand::class,
        HoldProcessCommand::class,
        RestartProcessCommand::class,
        RecordProcessWaitCommand::class,
        RecordFailedStopCommand::class,
        ShowProcessEndCommand::class,
        RecordShellSegmentsCommand::class,
        RecordShellSegmentRunsCommand::class,
        RecordShellSegmentSignalCommand::class,
        RecordActorPresenceCommand::class,
        UpdateStaleActorPresencesCommand::class,
        MarkActorOfflineCommand::class,
        RecordSetupProgressCommand::class,
        RecordServedRequestCommand::class,
        RecordSystemLogEntryCommand::class,
        RecordHealthCommand::class,
        RecordAgentActivityCommand::class,
        IgnoreHealthAlertCommand::class,
        ResumeHealthAlertCommand::class,
        UpdateDomainSwitchCommand::class,
        UpdateExtensionSwitchCommand::class,
        AnnounceReloadedDomainsCommand::class,
        LearnShellClassificationCommand::class,
        ListenHookCommand::class,
        ListenHooksCommand::class,
        MarkToolCardsStaleCommand::class,
        RenewToolCardCommand::class,
        KeepGivenTextCommand::class,
        ListenEventCommand::class,
        PushRootStatesCommand::class,
        RestoreRootStatesCommand::class,
        ClearStatesCommand::class,
        NotifyUpdateChangeCommand::class,
        RequestFactoryResetCommand::class,
        RequestUninstallCommand::class,
        RequestUpdateCommand::class,
    ];

    /**
     * The tools of the engine's own commands.
     *
     * @var list<class-string<Tool>>
     */
    private const array TOOLS = [
        CreateLinkTool::class,
        LearnShellClassificationTool::class,
        DeleteLinkTool::class,
        ShareRecordTool::class,
        EndRecordShareTool::class,
        TransferRecordTool::class,
        SearchTool::class,
        ReadHelpTool::class,
        ReadStopTool::class,
        IndexSystemLogTool::class,
        ReadSystemLogTool::class,
        IndexProcessesTool::class,
        UpdateSettingTool::class,
        ResetSettingTool::class,
        StartProcessTool::class,
        ReadProcessTool::class,
        StopProcessTool::class,
        UpdateProcessTool::class,
        ReadToolDescriptionTool::class,
        ConfirmTool::class,
    ];

    /**
     * The journal's own pages. They open with or without a signed-in user, so each names the middleware that checks it.
     *
     * @var list<class-string<PageObject>>
     */
    private const array PAGES = [
        LoginPage::class,
        AppCodeChallengePage::class,
        BackupCodeChallengePage::class,
        SettingsPage::class,
        SystemLogSettingsPage::class,
        SystemLogEntryPage::class,
        ProcessesSettingsPage::class,
        ProcessOutputPage::class,
        RequestLogSettingsPage::class,
        RequestLogEntryPage::class,
        DeveloperSettingsPage::class,
        AppearanceSettingsPage::class,
        UsersPage::class,
        JoinPage::class,
        ServicesSettingsPage::class,
        ResourcesSettingsPage::class,
        StorageSettingsPage::class,
        HealthSettingsPage::class,
        HealthMeasurePage::class,
        ServiceLogPage::class,
        DomainSettingsPage::class,
        ExtensionsSettingsPage::class,
        ExtensionVersionSettingsPage::class,
        ExtensionSettingsPage::class,
        HelpHomePage::class,
        HelpJournalPage::class,
        HelpSubjectPage::class,
        HelpGuidePage::class,
        HelpToolsPage::class,
        HelpToolPage::class,
        WelcomeSetupPage::class,
        CodeSetupPage::class,
        NameSetupPage::class,
        EmailSetupPage::class,
        PasswordSetupPage::class,
        ExtraSecuritySetupPage::class,
        ScanSetupPage::class,
        BackupCodesSetupPage::class,
        DoneSetupPage::class,
    ];

    /**
     * The menus every page may open.
     *
     * @var list<class-string>
     */
    private const array MENUS = [
        RecordMenu::class,
        SetupMenu::class,
        PageMenu::class,
        PanelMenu::class,
        ListGroupMenu::class,
        RecordShareMenuExtension::class,
        CodeBlockMenu::class,
        ExtensionMenu::class,
        TextMenu::class,
        HelpMenuExtension::class,
    ];

    /**
     * The screens of the installer and those every terminal shows, written ahead of time.
     *
     * @var list<class-string<TerminalMenu>>
     */
    private const array TERMINAL_MENUS = [
        InstallMenu::class,
        InstallRequirementsMenu::class,
        InstallWhereMenu::class,
        InstallClusterMenu::class,
        InstallReachMenu::class,
        InstallDomainMenu::class,
        InstallDomainCheckMenu::class,
        InstallSharingMenu::class,
        InstallLocationMenu::class,
        FolderInUseMenu::class,
        UnfinishedInstallMenu::class,
        StartOverMenu::class,
        ExistingInstallMenu::class,
        ReplaceInstallMenu::class,
        InstallReviewMenu::class,
        InstallProgressMenu::class,
        InstallClusterProgressMenu::class,
        InstallDockerMenu::class,
        InstallPermissionMenu::class,
        InstallGuideMenu::class,
        DockerAccessMenu::class,
        StartDockerMenu::class,
        WaitForDockerMenu::class,
        InstallFailureMenu::class,
        InstallReadyMenu::class,
        OpenPageMenu::class,
        FailureMenu::class,
    ];
}
