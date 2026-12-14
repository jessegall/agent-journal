<?php

declare(strict_types=1);

namespace Domain\Projects;

use App\Engine\Domains\Contracts\Domain;
use App\Engine\Domains\Contracts\RunningWorkSourceProvider;
use App\Engine\Domains\Contracts\ScheduledJobProvider;
use App\Engine\Domains\DependencyDeclaration;
use App\Engine\Domains\Navigation;
use App\Engine\Domains\NavigationItem;
use App\Engine\Domains\ScheduledJob;
use App\Engine\Instructions\Contracts\InstructionPlaceholderProvider;
use App\Engine\Instructions\Contracts\InstructionSourceProvider;
use App\Engine\Projects\Contracts\WorkingFolderSourceProvider;
use App\Engine\Search\Contracts\SearchProvider;
use App\Engine\Sessions\Events\DriverRunEnded;
use App\Engine\Sessions\Events\DriverRunStarted;
use App\Engine\Settings\Enums\SettingType;
use App\Engine\Settings\SettingDeclaration;
use App\Engine\Shell\Events\ProcessFinished;
use App\Enums\Icon;
use App\Http\Menus\Contracts\MenuExtensionProvider;
use App\Http\Pages\Contracts\InstructionPreviewExtensionProvider;
use App\Http\Pages\Contracts\ProjectChoiceSourceProvider;
use App\Http\Pages\Contracts\ReaderExtensionProvider;
use App\Http\Pages\Contracts\RecordCardProvider;
use App\Http\Pages\Setups\Contracts\SetupOptionProvider;
use App\Http\Screens\Contracts\ScreenProvider;
use Domain\Chat\ChatDomain;
use Domain\Chat\Events\ChatStartedInProject;
use Domain\Core\Agents\AgentsDomain;
use Domain\Projects\Commands\ApplyProjectTransfer\ApplyProjectTransferCommand;
use Domain\Projects\Commands\CancelFolderAccess\CancelFolderAccessCommand;
use Domain\Projects\Commands\CancelProjectLink\CancelProjectLinkCommand;
use Domain\Projects\Commands\ChooseProjectTransfer\ChooseProjectTransferCommand;
use Domain\Projects\Commands\CleanProjectLeftover\CleanProjectLeftoverCommand;
use Domain\Projects\Commands\ConfirmProjectBackup\ConfirmProjectBackupCommand;
use Domain\Projects\Commands\ConfirmProjectCheckout\ConfirmProjectCheckoutCommand;
use Domain\Projects\Commands\ConfirmProjectLink\ConfirmProjectLinkCommand;
use Domain\Projects\Commands\CopyProjectStorage\CopyProjectStorageCommand;
use Domain\Projects\Commands\CreateProject\CreateProjectCommand;
use Domain\Projects\Commands\CreateProjectBackup\CreateProjectBackupCommand;
use Domain\Projects\Commands\CreateProjectCheckout\CreateProjectCheckoutCommand;
use Domain\Projects\Commands\CreateProjectLink\CreateProjectLinkCommand;
use Domain\Projects\Commands\CreateProjectStorage\CreateProjectStorageCommand;
use Domain\Projects\Commands\CreateProjectTransfer\CreateProjectTransferCommand;
use Domain\Projects\Commands\CreateStorageLock\CreateStorageLockCommand;
use Domain\Projects\Commands\CreateStorageOperation\CreateStorageOperationCommand;
use Domain\Projects\Commands\DeleteProject\DeleteProjectCommand;
use Domain\Projects\Commands\DeleteProjectStorage\DeleteProjectStorageCommand;
use Domain\Projects\Commands\DeleteStorageLocks\DeleteStorageLocksCommand;
use Domain\Projects\Commands\KeepProjectLinkFiles\KeepProjectLinkFilesCommand;
use Domain\Projects\Commands\ReconnectProjectStorage\ReconnectProjectStorageCommand;
use Domain\Projects\Commands\RecordStorageInspection\RecordStorageInspectionCommand;
use Domain\Projects\Commands\RecordUnusedVolumes\RecordUnusedVolumesCommand;
use Domain\Projects\Commands\RequestFolderAccess\RequestFolderAccessCommand;
use Domain\Projects\Commands\RestoreProjectBackup\RestoreProjectBackupCommand;
use Domain\Projects\Commands\RestoreProjectLeftover\RestoreProjectLeftoverCommand;
use Domain\Projects\Commands\StartInstallationInspection\StartInstallationInspectionCommand;
use Domain\Projects\Commands\StartStorageInspection\StartStorageInspectionCommand;
use Domain\Projects\Commands\SwitchProjectStorage\SwitchProjectStorageCommand;
use Domain\Projects\Commands\UnlinkProjectStorage\UnlinkProjectStorageCommand;
use Domain\Projects\Commands\UpdateProject\UpdateProjectCommand;
use Domain\Projects\Commands\UpdateProjectBackup\UpdateProjectBackupCommand;
use Domain\Projects\Commands\UpdateProjectLink\UpdateProjectLinkCommand;
use Domain\Projects\Commands\UpdateProjectTransfer\UpdateProjectTransferCommand;
use Domain\Projects\Commands\UpdateStorageOperation\UpdateStorageOperationCommand;
use Domain\Projects\Commands\WriteProjectInstructions\WriteProjectInstructionsCommand;
use Domain\Projects\Events\ProjectCheckoutCreated;
use Domain\Projects\Events\ProjectCreated;
use Domain\Projects\Events\ProjectDeleted;
use Domain\Projects\Http\Menus\ProjectCheckoutMenuExtension;
use Domain\Projects\Http\Pages\DeletedProjectsPage;
use Domain\Projects\Http\Pages\ProjectShowPage;
use Domain\Projects\Http\Pages\ProjectsIndexPage;
use Domain\Projects\Http\Pages\Setups\ConnectProjectSetupPage;
use Domain\Projects\Http\Pages\Setups\FolderSetupPage;
use Domain\Projects\Http\Pages\Setups\LocalProjectSetupPage;
use Domain\Projects\Http\Pages\Setups\ProjectsConnectedSetupPage;
use Domain\Projects\Http\Pages\Setups\ReadySetupPage;
use Domain\Projects\Http\Pages\UnusedFilesPage;
use Domain\Projects\Http\ProjectAgentsReaderExtension;
use Domain\Projects\Http\ProjectCard;
use Domain\Projects\Http\ProjectCheckoutCard;
use Domain\Projects\Http\Setups\FolderSetupOption;
use Domain\Projects\Http\StoredProjectChoiceSource;
use Domain\Projects\Instructions\ProjectFolderPlaceholder;
use Domain\Projects\Instructions\ProjectInstructionSource;
use Domain\Projects\Instructions\ProjectInstructionsPreviewExtension;
use Domain\Projects\Instructions\ProjectNamePlaceholder;
use Domain\Projects\Jobs\InspectInstallationStorage;
use Domain\Projects\Jobs\ReadFolderAccess;
use Domain\Projects\Jobs\RemakeableVolumeCleanup;
use Domain\Projects\Jobs\ResumeStorageWork;
use Domain\Projects\Listeners\CloseProjectDock;
use Domain\Projects\Listeners\CreateCheckoutOfNewAgent;
use Domain\Projects\Listeners\DeleteStorageLockOfIdleActor;
use Domain\Projects\Listeners\DockProject;
use Domain\Projects\Listeners\DockProjectCheckout;
use Domain\Projects\Listeners\LockFolderOfTerminal;
use Domain\Projects\Mcp\Tools\CreateProjectBackupTool;
use Domain\Projects\Mcp\Tools\CreateProjectCheckoutTool;
use Domain\Projects\Mcp\Tools\CreateProjectTool;
use Domain\Projects\Mcp\Tools\DeleteProjectTool;
use Domain\Projects\Mcp\Tools\RestoreProjectBackupTool;
use Domain\Projects\Mcp\Tools\UpdateProjectTool;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\ProjectCheckout;
use Domain\Projects\Support\ProjectFolderSource;
use Domain\Projects\Support\RunningStorageWork;
use Override;

/**
 * The Projects domain: a codebase the journal works in: its name and the folder it lives in on the host.
 */
final readonly class ProjectsDomain implements Domain, InstructionPlaceholderProvider, InstructionPreviewExtensionProvider, InstructionSourceProvider, MenuExtensionProvider, ProjectChoiceSourceProvider, ReaderExtensionProvider, RecordCardProvider, RunningWorkSourceProvider, ScheduledJobProvider, ScreenProvider, SetupOptionProvider, WorkingFolderSourceProvider
{
    #[Override]
    public function dependencies(): DependencyDeclaration
    {
        return new DependencyDeclaration(
            required: [
                AgentsDomain::class,
            ],
            optional: [
                ChatDomain::class,
            ],
        );
    }

    #[Override]
    public function api(): string
    {
        return ProjectsApi::class;
    }

    #[Override]
    public function commands(): array
    {
        return [
            CreateProjectCommand::class,
            UpdateProjectCommand::class,
            DeleteProjectCommand::class,
            CleanProjectLeftoverCommand::class,
            CreateProjectLinkCommand::class,
            UpdateProjectLinkCommand::class,
            ConfirmProjectLinkCommand::class,
            CancelProjectLinkCommand::class,
            StartStorageInspectionCommand::class,
            RecordStorageInspectionCommand::class,
            StartInstallationInspectionCommand::class,
            RecordUnusedVolumesCommand::class,
            CreateProjectStorageCommand::class,
            UpdateStorageOperationCommand::class,
            RequestFolderAccessCommand::class,
            CancelFolderAccessCommand::class,
            ReconnectProjectStorageCommand::class,
            KeepProjectLinkFilesCommand::class,
            UnlinkProjectStorageCommand::class,
            CreateProjectCheckoutCommand::class,
            ConfirmProjectCheckoutCommand::class,
            CreateStorageOperationCommand::class,
            CreateStorageLockCommand::class,
            DeleteStorageLocksCommand::class,
            WriteProjectInstructionsCommand::class,
            CreateProjectBackupCommand::class,
            CreateProjectTransferCommand::class,
            ApplyProjectTransferCommand::class,
            ChooseProjectTransferCommand::class,
            ConfirmProjectBackupCommand::class,
            UpdateProjectBackupCommand::class,
            UpdateProjectTransferCommand::class,
            RestoreProjectBackupCommand::class,
            DeleteProjectStorageCommand::class,
            CopyProjectStorageCommand::class,
            SwitchProjectStorageCommand::class,
            RestoreProjectLeftoverCommand::class,
        ];
    }

    #[Override]
    public function mcpTools(): array
    {
        return [
            CreateProjectTool::class,
            UpdateProjectTool::class,
            DeleteProjectTool::class,
            CreateProjectCheckoutTool::class,
            CreateProjectBackupTool::class,
            RestoreProjectBackupTool::class,
        ];
    }

    #[Override]
    public function listeners(): array
    {
        return [
            ChatStartedInProject::class => [
                CreateCheckoutOfNewAgent::class,
            ],
            ProjectCreated::class => [
                DockProject::class,
            ],
            ProjectCheckoutCreated::class => [
                DockProjectCheckout::class,
            ],
            ProjectDeleted::class => [
                CloseProjectDock::class,
            ],
            DriverRunStarted::class => [
                LockFolderOfTerminal::class,
            ],
            DriverRunEnded::class => [
                DeleteStorageLockOfIdleActor::class,
            ],
            ProcessFinished::class => [
                DeleteStorageLockOfIdleActor::class,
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
    public function screens(): array
    {
        return [
            ConnectProjectSetupPage::class,
            FolderSetupPage::class,
            LocalProjectSetupPage::class,
            ProjectsConnectedSetupPage::class,
            ReadySetupPage::class,
            ProjectsIndexPage::class,
            UnusedFilesPage::class,
            DeletedProjectsPage::class,
            ProjectShowPage::class,
        ];
    }

    #[Override]
    public function recordTypes(): array
    {
        return [
            'project' => Project::class,
            'checkout' => ProjectCheckout::class,
        ];
    }

    #[Override]
    public function searchProvider(): SearchProvider
    {
        return new ProjectSearch();
    }

    #[Override]
    public function settings(): array
    {
        return [
            new SettingDeclaration(RemakeableVolumeCleanup::WAITING_DAYS, __('projects.settings.label.remakeable_volume_days'), SettingType::Number, 7),
        ];
    }

    #[Override]
    public function runningWorkSources(): array
    {
        return [
            RunningStorageWork::class,
        ];
    }

    #[Override]
    public function states(): array
    {
        return [];
    }

    #[Override]
    public function navigation(): Navigation
    {
        return Navigation::of(new NavigationItem('projects.index', __('projects.navigation.label'), Icon::Project));
    }

    #[Override]
    public function setupOptions(): array
    {
        return [
            FolderSetupOption::class,
        ];
    }

    #[Override]
    public function instructionPlaceholders(): array
    {
        return [
            ProjectNamePlaceholder::class,
            ProjectFolderPlaceholder::class,
        ];
    }

    #[Override]
    public function instructionPreviewExtensions(): array
    {
        return [
            ProjectInstructionsPreviewExtension::class,
        ];
    }

    #[Override]
    public function instructionSources(): array
    {
        return [
            ProjectInstructionSource::class,
        ];
    }

    #[Override]
    public function readerExtensions(): array
    {
        return [
            ProjectAgentsReaderExtension::class,
        ];
    }

    #[Override]
    public function scheduledJobs(): array
    {
        return [
            ScheduledJob::from(['job' => ResumeStorageWork::class, 'minutes' => 1]),
            ScheduledJob::from(['job' => ReadFolderAccess::class, 'minutes' => 1]),
            ScheduledJob::from(['job' => InspectInstallationStorage::class, 'minutes' => 30]),
        ];
    }

    #[Override]
    public function projectChoiceSource(): string
    {
        return StoredProjectChoiceSource::class;
    }

    #[Override]
    public function recordCards(): array
    {
        return [
            ProjectCard::class,
            ProjectCheckoutCard::class,
        ];
    }

    #[Override]
    public function menuExtensions(): array
    {
        return [
            ProjectCheckoutMenuExtension::class,
        ];
    }

    #[Override]
    public function workingFolderSource(): string
    {
        return ProjectFolderSource::class;
    }
}
