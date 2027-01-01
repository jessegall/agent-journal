<?php

declare(strict_types=1);

namespace Domain\Projects;

use App\Engine\Domains\Attributes\Registers;
use App\Engine\Domains\Contracts\Domain;
use App\Engine\Domains\DependencyDeclaration;
use App\Engine\Domains\Navigation;
use App\Engine\Domains\NavigationItem;
use App\Engine\Domains\NavigationSection;
use App\Engine\Sessions\Events\DriverRunEnded;
use App\Engine\Sessions\Events\DriverRunStarted;
use App\Engine\Sessions\Events\FileChangesRecorded;
use App\Engine\Settings\SettingDeclaration;
use App\Engine\Shell\Events\ProcessFinished;
use App\Engine\Shell\Events\ProcessTypeUpdated;
use App\Enums\Icon;
use Domain\Automation\AutomationDomain;
use Domain\Chat\ChatDomain;
use Domain\Chat\Events\ChatStartedInProject;
use Domain\Comments\CommentsDomain;
use Domain\Core\Agents\AgentsDomain;
use Domain\Core\Agents\Events\AgentDeleted;
use Domain\Core\Agents\Events\AgentDismissed;
use Domain\Core\Agents\Events\NativeOccurrenceChanged;
use Domain\Core\Inboxes\InboxesDomain;
use Domain\Projects\Commands\AddProjectFolderAgent\AddProjectFolderAgentCommand;
use Domain\Projects\Commands\AllowFolderAgents\AllowFolderAgentsCommand;
use Domain\Projects\Commands\ApplyProjectTransfer\ApplyProjectTransferCommand;
use Domain\Projects\Commands\BreakOffStorageOperation\BreakOffStorageOperationCommand;
use Domain\Projects\Commands\CancelFolderAccess\CancelFolderAccessCommand;
use Domain\Projects\Commands\ChangeProjectCopy\ChangeProjectCopyCommand;
use Domain\Projects\Commands\ChangeProjectDocker\ChangeProjectDockerCommand;
use Domain\Projects\Commands\ChangeProjectTests\ChangeProjectTestsCommand;
use Domain\Projects\Commands\ChooseProjectCheckout\ChooseProjectCheckoutCommand;
use Domain\Projects\Commands\ChooseProjectTransfer\ChooseProjectTransferCommand;
use Domain\Projects\Commands\CleanProjectLeftover\CleanProjectLeftoverCommand;
use Domain\Projects\Commands\CloneProjectRepository\CloneProjectRepositoryCommand;
use Domain\Projects\Commands\CopyProjectStorage\CopyProjectStorageCommand;
use Domain\Projects\Commands\CreateProject\CreateProjectCommand;
use Domain\Projects\Commands\CreateProjectBackup\CreateProjectBackupCommand;
use Domain\Projects\Commands\CreateProjectCheckout\CreateProjectCheckoutCommand;
use Domain\Projects\Commands\CreateProjectLink\CreateProjectLinkCommand;
use Domain\Projects\Commands\CreateProjectStorage\CreateProjectStorageCommand;
use Domain\Projects\Commands\CreateProjectTransfer\CreateProjectTransferCommand;
use Domain\Projects\Commands\CreateStorageLock\CreateStorageLockCommand;
use Domain\Projects\Commands\DeleteEarlierInstall\DeleteEarlierInstallCommand;
use Domain\Projects\Commands\DeleteProject\DeleteProjectCommand;
use Domain\Projects\Commands\DeleteProjectStorage\DeleteProjectStorageCommand;
use Domain\Projects\Commands\DeleteStorageLocks\DeleteStorageLocksCommand;
use Domain\Projects\Commands\DeleteUnusedVolume\DeleteUnusedVolumeCommand;
use Domain\Projects\Commands\DeleteUnusedVolumes\DeleteUnusedVolumesCommand;
use Domain\Projects\Commands\EndDeletedAgentCheckouts\EndDeletedAgentCheckoutsCommand;
use Domain\Projects\Commands\EndNativeCheckout\EndNativeCheckoutCommand;
use Domain\Projects\Commands\EndProjectCheckout\EndProjectCheckoutCommand;
use Domain\Projects\Commands\EndStorageLockTurns\EndStorageLockTurnsCommand;
use Domain\Projects\Commands\FinishBundleUpload\FinishBundleUploadCommand;
use Domain\Projects\Commands\GiveProjectToChat\GiveProjectToChatCommand;
use Domain\Projects\Commands\GrantProjectDocker\GrantProjectDockerCommand;
use Domain\Projects\Commands\ImportProject\ImportProjectCommand;
use Domain\Projects\Commands\KeepLinkedFiles\KeepLinkedFilesCommand;
use Domain\Projects\Commands\LinkProjectFolder\LinkProjectFolderCommand;
use Domain\Projects\Commands\MoveProjectBranch\MoveProjectBranchCommand;
use Domain\Projects\Commands\NoteLinkMachine\NoteLinkMachineCommand;
use Domain\Projects\Commands\NoteMissingPrograms\NoteMissingProgramsCommand;
use Domain\Projects\Commands\NoteProjectDockerActor\NoteProjectDockerActorCommand;
use Domain\Projects\Commands\NoteProjectDockerUse\NoteProjectDockerUseCommand;
use Domain\Projects\Commands\OpenProjectBundle\OpenProjectBundleCommand;
use Domain\Projects\Commands\PublishProjectBundle\PublishProjectBundleCommand;
use Domain\Projects\Commands\ReceiveBundlePart\ReceiveBundlePartCommand;
use Domain\Projects\Commands\ReconnectProjectStorage\ReconnectProjectStorageCommand;
use Domain\Projects\Commands\RecordProjectBundle\RecordProjectBundleCommand;
use Domain\Projects\Commands\RecordStorageInspection\RecordStorageInspectionCommand;
use Domain\Projects\Commands\RecordUnusedVolumes\RecordUnusedVolumesCommand;
use Domain\Projects\Commands\RecordVolumeSizes\RecordVolumeSizesCommand;
use Domain\Projects\Commands\RefuseProjectDocker\RefuseProjectDockerCommand;
use Domain\Projects\Commands\ReleaseProjectDocker\ReleaseProjectDockerCommand;
use Domain\Projects\Commands\RequestFolderAccess\RequestFolderAccessCommand;
use Domain\Projects\Commands\RestartProjectCheckout\RestartProjectCheckoutCommand;
use Domain\Projects\Commands\RestoreProjectBackup\RestoreProjectBackupCommand;
use Domain\Projects\Commands\RestoreProjectLeftover\RestoreProjectLeftoverCommand;
use Domain\Projects\Commands\RetryProjectImport\RetryProjectImportCommand;
use Domain\Projects\Commands\RetryProjectRepository\RetryProjectRepositoryCommand;
use Domain\Projects\Commands\ShareNativeCheckout\ShareNativeCheckoutCommand;
use Domain\Projects\Commands\StartAgentCheckout\StartAgentCheckoutCommand;
use Domain\Projects\Commands\StartFolderWork\StartFolderWorkCommand;
use Domain\Projects\Commands\StartInstallationInspection\StartInstallationInspectionCommand;
use Domain\Projects\Commands\StartStorageInspection\StartStorageInspectionCommand;
use Domain\Projects\Commands\StopFolderAgents\StopFolderAgentsCommand;
use Domain\Projects\Commands\StopFolderWork\StopFolderWorkCommand;
use Domain\Projects\Commands\SwitchProjectStorage\SwitchProjectStorageCommand;
use Domain\Projects\Commands\UnlinkProjectFolder\UnlinkProjectFolderCommand;
use Domain\Projects\Commands\UnlinkProjectStorage\UnlinkProjectStorageCommand;
use Domain\Projects\Commands\UpdateProject\UpdateProjectCommand;
use Domain\Projects\Commands\UpdateProjectTransfer\UpdateProjectTransferCommand;
use Domain\Projects\Commands\UpdateStorageOperation\UpdateStorageOperationCommand;
use Domain\Projects\Files\PrivateFilesFile;
use Domain\Projects\Files\ProjectMachineFileSource;
use Domain\Projects\Http\AgentProjectSetting;
use Domain\Projects\Http\Extensions\NewProjectSpotlight;
use Domain\Projects\Http\FolderCommandMark;
use Domain\Projects\Http\FolderFileMark;
use Domain\Projects\Http\Menus\ProjectChatMenuExtension;
use Domain\Projects\Http\Menus\ProjectCheckoutMenuExtension;
use Domain\Projects\Http\Menus\ProjectImportMenuExtension;
use Domain\Projects\Http\Pages\DeletedProjectsPage;
use Domain\Projects\Http\Pages\ProjectShowPage;
use Domain\Projects\Http\Pages\ProjectsIndexPage;
use Domain\Projects\Http\Pages\Setups\ConnectProjectSetupPage;
use Domain\Projects\Http\Pages\Setups\TerminalSetupPage;
use Domain\Projects\Http\Pages\UnusedFilesPage;
use Domain\Projects\Http\ProjectCard;
use Domain\Projects\Http\ProjectChatsPart;
use Domain\Projects\Http\ProjectCheckoutCard;
use Domain\Projects\Http\Setups\NewProjectSetupOption;
use Domain\Projects\Http\Setups\TerminalSetupOption;
use Domain\Projects\Http\StoredProjectChoiceSource;
use Domain\Projects\Installers\GivenProjectFolderInstaller;
use Domain\Projects\Installers\ProjectFolderInstaller;
use Domain\Projects\Instructions\ProjectFolderPlaceholder;
use Domain\Projects\Instructions\ProjectInstructionSource;
use Domain\Projects\Instructions\ProjectNamePlaceholder;
use Domain\Projects\Jobs\AbandonedWorktreeCleanup;
use Domain\Projects\Jobs\ClearProjectDocker;
use Domain\Projects\Jobs\EmptyAgentFolderCleanup;
use Domain\Projects\Jobs\EndedTransferCleanup;
use Domain\Projects\Jobs\InspectInstallationStorage;
use Domain\Projects\Jobs\ProjectBundleFilesCleanup;
use Domain\Projects\Jobs\ReadFolderAccess;
use Domain\Projects\Jobs\RemakeableVolumeCleanup;
use Domain\Projects\Jobs\ResumeStorageWork;
use Domain\Projects\Jobs\StopIdleProjectDocker;
use Domain\Projects\Jobs\WorktreeMeasurement;
use Domain\Projects\Listeners\CleanUpWorktreesOfGoneAgent;
use Domain\Projects\Listeners\CreateCheckoutOfNewAgent;
use Domain\Projects\Listeners\DeleteStorageLockOfIdleActor;
use Domain\Projects\Listeners\EndCheckoutsOfDeletedAgent;
use Domain\Projects\Listeners\EndNativeCheckout;
use Domain\Projects\Listeners\LockFolderOfTerminal;
use Domain\Projects\Listeners\NoteDockerUseOfActor;
use Domain\Projects\Listeners\ShareNativeCheckout;
use Domain\Projects\Listeners\TellReadersOfChangedFiles;
use Domain\Projects\Mcp\Tools\ChangeProjectDockerTool;
use Domain\Projects\Mcp\Tools\CreateProjectBackupTool;
use Domain\Projects\Mcp\Tools\CreateProjectCheckoutTool;
use Domain\Projects\Mcp\Tools\CreateProjectTool;
use Domain\Projects\Mcp\Tools\DeleteProjectTool;
use Domain\Projects\Mcp\Tools\FolderReadTool;
use Domain\Projects\Mcp\Tools\FolderResultTool;
use Domain\Projects\Mcp\Tools\FolderRunTool;
use Domain\Projects\Mcp\Tools\FolderStopTool;
use Domain\Projects\Mcp\Tools\FolderWriteTool;
use Domain\Projects\Mcp\Tools\IndexProjectsTool;
use Domain\Projects\Mcp\Tools\RestoreProjectBackupTool;
use Domain\Projects\Mcp\Tools\UpdateProjectTool;
use Domain\Projects\Menus\AllowAgentsMenu;
use Domain\Projects\Menus\ChooseServerMenu;
use Domain\Projects\Menus\ConfirmGetMenu;
use Domain\Projects\Menus\ConfirmSendMenu;
use Domain\Projects\Menus\FolderNotConnectedMenu;
use Domain\Projects\Menus\LinkConfirmMenu;
use Domain\Projects\Menus\TransferComparingMenu;
use Domain\Projects\Menus\TransferMovingMenu;
use Domain\Projects\Menus\UnknownFolderMenu;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\ProjectBundle;
use Domain\Projects\Models\ProjectCheckout;
use Domain\Projects\Overview\ProjectOverviewSection;
use Domain\Projects\States\ProjectsRootState;
use Domain\Projects\Support\BackupStorage;
use Domain\Projects\Support\CleanCopyStorage;
use Domain\Projects\Support\KnownProjectFolders;
use Domain\Projects\Support\LinkedFolderSender;
use Domain\Projects\Support\ProjectAudience;
use Domain\Projects\Support\ProjectCheckRunner;
use Domain\Projects\Support\ProjectDockerRunner;
use Domain\Projects\Support\ProjectFolderSource;
use Domain\Projects\Support\ProjectVolumeStorage;
use Domain\Projects\Support\RunningStorageWork;
use Domain\Projects\Support\WorktreeCopySource;
use Override;

/**
 * The Projects domain: a codebase the journal works in: its name and the folder it lives in on the host.
 */
#[Registers(
    models: [
        'project' => Project::class,
        'project_bundle' => ProjectBundle::class,
        'checkout' => ProjectCheckout::class,
    ],
    commands: [
        EndDeletedAgentCheckoutsCommand::class,
        EndNativeCheckoutCommand::class,
        ShareNativeCheckoutCommand::class,
        StartAgentCheckoutCommand::class,
        RefuseProjectDockerCommand::class,
        ChangeProjectDockerCommand::class,
        ChangeProjectTestsCommand::class,
        GrantProjectDockerCommand::class,
        ReleaseProjectDockerCommand::class,
        CreateProjectCommand::class,
        UpdateProjectCommand::class,
        DeleteProjectCommand::class,
        CleanProjectLeftoverCommand::class,
        CreateProjectLinkCommand::class,
        LinkProjectFolderCommand::class,
        NoteMissingProgramsCommand::class,
        NoteLinkMachineCommand::class,
        ChangeProjectCopyCommand::class,
        OpenProjectBundleCommand::class,
        MoveProjectBranchCommand::class,
        ReceiveBundlePartCommand::class,
        FinishBundleUploadCommand::class,
        PublishProjectBundleCommand::class,
        RecordProjectBundleCommand::class,
        AddProjectFolderAgentCommand::class,
        GiveProjectToChatCommand::class,
        AllowFolderAgentsCommand::class,
        StopFolderAgentsCommand::class,
        StartFolderWorkCommand::class,
        StopFolderWorkCommand::class,
        KeepLinkedFilesCommand::class,
        UnlinkProjectFolderCommand::class,
        StartStorageInspectionCommand::class,
        RecordStorageInspectionCommand::class,
        StartInstallationInspectionCommand::class,
        RecordUnusedVolumesCommand::class,
        DeleteUnusedVolumeCommand::class,
        DeleteUnusedVolumesCommand::class,
        DeleteEarlierInstallCommand::class,
        RecordVolumeSizesCommand::class,
        CreateProjectStorageCommand::class,
        CloneProjectRepositoryCommand::class,
        UpdateStorageOperationCommand::class,
        BreakOffStorageOperationCommand::class,
        RequestFolderAccessCommand::class,
        CancelFolderAccessCommand::class,
        ReconnectProjectStorageCommand::class,
        UnlinkProjectStorageCommand::class,
        CreateProjectCheckoutCommand::class,
        RestartProjectCheckoutCommand::class,
        ChooseProjectCheckoutCommand::class,
        EndProjectCheckoutCommand::class,
        ImportProjectCommand::class,
        RetryProjectImportCommand::class,
        RetryProjectRepositoryCommand::class,
        CreateStorageLockCommand::class,
        DeleteStorageLocksCommand::class,
        EndStorageLockTurnsCommand::class,
        NoteProjectDockerActorCommand::class,
        NoteProjectDockerUseCommand::class,
        CreateProjectBackupCommand::class,
        CreateProjectTransferCommand::class,
        ApplyProjectTransferCommand::class,
        ChooseProjectTransferCommand::class,
        UpdateProjectTransferCommand::class,
        RestoreProjectBackupCommand::class,
        DeleteProjectStorageCommand::class,
        CopyProjectStorageCommand::class,
        SwitchProjectStorageCommand::class,
        RestoreProjectLeftoverCommand::class,
    ],
    tools: [
        FolderReadTool::class,
        FolderResultTool::class,
        FolderStopTool::class,
        FolderRunTool::class,
        FolderWriteTool::class,
        IndexProjectsTool::class,
        CreateProjectTool::class,
        UpdateProjectTool::class,
        ChangeProjectDockerTool::class,
        DeleteProjectTool::class,
        CreateProjectCheckoutTool::class,
        CreateProjectBackupTool::class,
        RestoreProjectBackupTool::class,
    ],
    states: [ProjectsRootState::class],
    pages: [
        ConnectProjectSetupPage::class,
        TerminalSetupPage::class,
        ProjectsIndexPage::class,
        UnusedFilesPage::class,
        DeletedProjectsPage::class,
        ProjectShowPage::class,
    ],
    extensions: [
        NewProjectSpotlight::class,
        ProjectOverviewSection::class,
        RunningStorageWork::class,
        KnownProjectFolders::class,
        ProjectCard::class,
        ProjectCheckoutCard::class,
        ProjectDockerRunner::class,
        FolderFileMark::class,
        FolderCommandMark::class,
        StoredProjectChoiceSource::class,
        AgentProjectSetting::class,
        NewProjectSetupOption::class,
        TerminalSetupOption::class,
        ProjectInstructionSource::class,
        ProjectNamePlaceholder::class,
        ProjectFolderPlaceholder::class,
        ProjectFolderSource::class,
        ProjectFolderInstaller::class,
        GivenProjectFolderInstaller::class,
        ProjectAudience::class,
        ProjectCheckRunner::class,
        ProjectChatMenuExtension::class,
        ProjectImportMenuExtension::class,
        ProjectCheckoutMenuExtension::class,
        ProjectChatsPart::class,
        ChooseServerMenu::class,
        ConfirmGetMenu::class,
        ConfirmSendMenu::class,
        FolderNotConnectedMenu::class,
        AllowAgentsMenu::class,
        LinkConfirmMenu::class,
        UnknownFolderMenu::class,
        TransferComparingMenu::class,
        TransferMovingMenu::class,
        PrivateFilesFile::class,
        ProjectMachineFileSource::class,
        ResumeStorageWork::class,
        ReadFolderAccess::class,
        InspectInstallationStorage::class,
        StopIdleProjectDocker::class,
        ClearProjectDocker::class,
        AbandonedWorktreeCleanup::class,
        WorktreeMeasurement::class,
        WorktreeCopySource::class,
        EndedTransferCleanup::class,
        ProjectBundleFilesCleanup::class,
        EmptyAgentFolderCleanup::class,
        LinkedFolderSender::class,
        ProjectVolumeStorage::class,
        CleanCopyStorage::class,
        BackupStorage::class,
    ],
)]
final readonly class ProjectsDomain implements Domain
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function title(): string
    {
        return __('projects.domain.title');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function description(): string
    {
        return __('projects.domain.description');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function dependencies(): DependencyDeclaration
    {
        return new DependencyDeclaration(
            required: [AgentsDomain::class, InboxesDomain::class],
            optional: [AutomationDomain::class, ChatDomain::class, CommentsDomain::class],
        );
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function listeners(): array
    {
        return [
            ChatStartedInProject::class => [CreateCheckoutOfNewAgent::class],
            AgentDeleted::class => [EndCheckoutsOfDeletedAgent::class, CleanUpWorktreesOfGoneAgent::class],
            AgentDismissed::class => [CleanUpWorktreesOfGoneAgent::class],
            DriverRunStarted::class => [LockFolderOfTerminal::class],
            NativeOccurrenceChanged::class => [ShareNativeCheckout::class, EndNativeCheckout::class],
            DriverRunEnded::class => [DeleteStorageLockOfIdleActor::class, NoteDockerUseOfActor::class],
            ProcessFinished::class => [DeleteStorageLockOfIdleActor::class, NoteDockerUseOfActor::class],
            ProcessTypeUpdated::class => [DeleteStorageLockOfIdleActor::class],
            FileChangesRecorded::class => [TellReadersOfChangedFiles::class],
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
        return [dirname(__DIR__).'/routes/web.php'];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function settings(): array
    {
        return [
            SettingDeclaration::number(
                RemakeableVolumeCleanup::WAITING_DAYS,
                __('projects.settings.label.remakeable_volume_days'),
                __('projects.settings.description.remakeable_volume_days'),
                7,
                __('projects.settings.unit.days'),
            ),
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
                'projects.index',
                __('projects.navigation.label'),
                Icon::Project,
                section: NavigationSection::Projects,
                position: 10,
                words: [__('projects.navigation.words')],
            ),
        );
    }
}
