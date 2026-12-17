<?php

declare(strict_types=1);

namespace Domain\Projects;

use App\Engine\Domains\Contracts\Domain;
use App\Engine\Domains\Contracts\RunningWorkSourceProvider;
use App\Engine\Domains\Contracts\ScheduledJobProvider;
use App\Engine\Domains\DependencyDeclaration;
use App\Engine\Domains\Navigation;
use App\Engine\Domains\NavigationItem;
use App\Engine\Domains\NavigationSection;
use App\Engine\Domains\ScheduledJob;
use App\Engine\Instructions\Contracts\InstructionPlaceholderProvider;
use App\Engine\Instructions\Contracts\InstructionSourceProvider;
use App\Engine\Projects\Contracts\ProjectDockerProvider;
use App\Engine\Projects\Contracts\WorkingFolderSourceProvider;
use App\Engine\Search\Contracts\SearchProvider;
use App\Engine\Sessions\Events\DriverRunEnded;
use App\Engine\Sessions\Events\DriverRunStarted;
use App\Engine\Settings\Enums\SettingGroup;
use App\Engine\Settings\SettingDeclaration;
use App\Engine\Shell\Events\ProcessFinished;
use App\Enums\Icon;
use App\Http\Menus\Contracts\MenuExtensionProvider;
use App\Http\Pages\ActionDefinition;
use App\Http\Pages\Contracts\ActionMarkProvider;
use App\Http\Pages\Contracts\ProjectChoiceSourceProvider;
use App\Http\Pages\Contracts\ReaderExtensionProvider;
use App\Http\Pages\Contracts\RecordCardProvider;
use App\Http\Pages\Dto\MarkPreview;
use App\Http\Pages\Enums\MarkStep;
use App\Http\Pages\Setups\Contracts\SetupOptionProvider;
use App\Http\Screens\Contracts\ScreenProvider;
use Domain\Chat\ChatDomain;
use Domain\Chat\Events\ChatStartedInProject;
use Domain\Core\Agents\AgentsDomain;
use Domain\Core\Agents\Events\NativeOccurrenceChanged;
use Domain\Core\Inboxes\InboxesDomain;
use Domain\Profiles\ProfilesDomain;
use Domain\Projects\Commands\ApplyProjectTransfer\ApplyProjectTransferCommand;
use Domain\Projects\Commands\CancelFolderAccess\CancelFolderAccessCommand;
use Domain\Projects\Commands\ChangeProjectDocker\ChangeProjectDockerCommand;
use Domain\Projects\Commands\ChooseProjectTransfer\ChooseProjectTransferCommand;
use Domain\Projects\Commands\CleanProjectLeftover\CleanProjectLeftoverCommand;
use Domain\Projects\Commands\CopyProjectStorage\CopyProjectStorageCommand;
use Domain\Projects\Commands\CreateProject\CreateProjectCommand;
use Domain\Projects\Commands\CreateProjectBackup\CreateProjectBackupCommand;
use Domain\Projects\Commands\CreateProjectCheckout\CreateProjectCheckoutCommand;
use Domain\Projects\Commands\CreateProjectLink\CreateProjectLinkCommand;
use Domain\Projects\Commands\CreateProjectStorage\CreateProjectStorageCommand;
use Domain\Projects\Commands\CreateProjectTransfer\CreateProjectTransferCommand;
use Domain\Projects\Commands\CreateStorageLock\CreateStorageLockCommand;
use Domain\Projects\Commands\DeleteProject\DeleteProjectCommand;
use Domain\Projects\Commands\DeleteProjectStorage\DeleteProjectStorageCommand;
use Domain\Projects\Commands\DeleteStorageLocks\DeleteStorageLocksCommand;
use Domain\Projects\Commands\DeleteUnusedVolumes\DeleteUnusedVolumesCommand;
use Domain\Projects\Commands\DispatchAgent\DispatchAgentCommand;
use Domain\Projects\Commands\EndNativeCheckout\EndNativeCheckoutCommand;
use Domain\Projects\Commands\GrantProjectDocker\GrantProjectDockerCommand;
use Domain\Projects\Commands\LinkProjectFolder\LinkProjectFolderCommand;
use Domain\Projects\Commands\ReconnectProjectStorage\ReconnectProjectStorageCommand;
use Domain\Projects\Commands\RecordRunCheckout\RecordRunCheckoutCommand;
use Domain\Projects\Commands\RecordStorageInspection\RecordStorageInspectionCommand;
use Domain\Projects\Commands\RecordUnusedVolumes\RecordUnusedVolumesCommand;
use Domain\Projects\Commands\RefuseProjectDocker\RefuseProjectDockerCommand;
use Domain\Projects\Commands\ReleaseProjectDocker\ReleaseProjectDockerCommand;
use Domain\Projects\Commands\RequestFolderAccess\RequestFolderAccessCommand;
use Domain\Projects\Commands\ReserveImportDestination\ReserveImportDestinationCommand;
use Domain\Projects\Commands\RestoreProjectBackup\RestoreProjectBackupCommand;
use Domain\Projects\Commands\RestoreProjectLeftover\RestoreProjectLeftoverCommand;
use Domain\Projects\Commands\ShareNativeCheckout\ShareNativeCheckoutCommand;
use Domain\Projects\Commands\StartInstallationInspection\StartInstallationInspectionCommand;
use Domain\Projects\Commands\StartStorageInspection\StartStorageInspectionCommand;
use Domain\Projects\Commands\SwitchProjectStorage\SwitchProjectStorageCommand;
use Domain\Projects\Commands\UnlinkProjectStorage\UnlinkProjectStorageCommand;
use Domain\Projects\Commands\UpdateProject\UpdateProjectCommand;
use Domain\Projects\Commands\UpdateProjectLink\UpdateProjectLinkCommand;
use Domain\Projects\Commands\UpdateProjectTransfer\UpdateProjectTransferCommand;
use Domain\Projects\Commands\UpdateStorageOperation\UpdateStorageOperationCommand;
use Domain\Projects\Http\Menus\ProjectChatMenuExtension;
use Domain\Projects\Http\Menus\ProjectCheckoutMenuExtension;
use Domain\Projects\Http\Pages\AddProject\AddFolderProjectPage;
use Domain\Projects\Http\Pages\AddProject\AddLocalProjectPage;
use Domain\Projects\Http\Pages\AddProject\AddNewProjectPage;
use Domain\Projects\Http\Pages\AddProject\AddProjectPage;
use Domain\Projects\Http\Pages\AddProject\ProjectAddedPage;
use Domain\Projects\Http\Pages\DeletedProjectsPage;
use Domain\Projects\Http\Pages\ProjectShowPage;
use Domain\Projects\Http\Pages\ProjectsIndexPage;
use Domain\Projects\Http\Pages\Setups\ConnectProjectSetupPage;
use Domain\Projects\Http\Pages\Setups\FolderSetupPage;
use Domain\Projects\Http\Pages\Setups\LocalProjectSetupPage;
use Domain\Projects\Http\Pages\Setups\NewProjectSetupPage;
use Domain\Projects\Http\Pages\Setups\ProjectsConnectedSetupPage;
use Domain\Projects\Http\Pages\Setups\ReadySetupPage;
use Domain\Projects\Http\Pages\UnusedFilesPage;
use Domain\Projects\Http\ProjectAgentsReaderExtension;
use Domain\Projects\Http\ProjectCard;
use Domain\Projects\Http\ProjectCheckoutCard;
use Domain\Projects\Http\Setups\FolderSetupOption;
use Domain\Projects\Http\Setups\NewProjectSetupOption;
use Domain\Projects\Http\StoredProjectChoiceSource;
use Domain\Projects\Instructions\DispatchInstructionSource;
use Domain\Projects\Instructions\ProjectFolderPlaceholder;
use Domain\Projects\Instructions\ProjectInstructionSource;
use Domain\Projects\Instructions\ProjectNamePlaceholder;
use Domain\Projects\Jobs\InspectInstallationStorage;
use Domain\Projects\Jobs\ReadFolderAccess;
use Domain\Projects\Jobs\RemakeableVolumeCleanup;
use Domain\Projects\Jobs\ResumeStorageWork;
use Domain\Projects\Jobs\StopIdleProjectDocker;
use Domain\Projects\Listeners\CreateCheckoutOfNewAgent;
use Domain\Projects\Listeners\DeleteStorageLockOfIdleActor;
use Domain\Projects\Listeners\EndNativeCheckout;
use Domain\Projects\Listeners\LockFolderOfTerminal;
use Domain\Projects\Listeners\RecordRunCheckout;
use Domain\Projects\Listeners\ShareNativeCheckout;
use Domain\Projects\Mcp\Tools\CreateProjectBackupTool;
use Domain\Projects\Mcp\Tools\CreateProjectCheckoutTool;
use Domain\Projects\Mcp\Tools\CreateProjectTool;
use Domain\Projects\Mcp\Tools\DeleteProjectTool;
use Domain\Projects\Mcp\Tools\DispatchAgentTool;
use Domain\Projects\Mcp\Tools\IndexProjectsTool;
use Domain\Projects\Mcp\Tools\RestoreProjectBackupTool;
use Domain\Projects\Mcp\Tools\UpdateProjectTool;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\ProjectCheckout;
use Domain\Projects\Support\ProjectDockerRunner;
use Domain\Projects\Support\ProjectFolderSource;
use Domain\Projects\Support\RunningStorageWork;
use Override;

/**
 * The Projects domain: a codebase the journal works in: its name and the folder it lives in on the host.
 */
final readonly class ProjectsDomain implements ActionMarkProvider, Domain, InstructionPlaceholderProvider, InstructionSourceProvider, MenuExtensionProvider, ProjectChoiceSourceProvider, ProjectDockerProvider, ReaderExtensionProvider, RecordCardProvider, RunningWorkSourceProvider, ScheduledJobProvider, ScreenProvider, SetupOptionProvider, WorkingFolderSourceProvider
{
    #[Override]
    public function title(): string
    {
        return __('projects.domain.title');
    }

    #[Override]
    public function description(): string
    {
        return __('projects.domain.description');
    }

    #[Override]
    public function projectDocker(): string
    {
        return ProjectDockerRunner::class;
    }

    #[Override]
    public function dependencies(): DependencyDeclaration
    {
        return new DependencyDeclaration(
            required: [
                AgentsDomain::class,
                InboxesDomain::class,
            ],
            optional: [
                ChatDomain::class,
                ProfilesDomain::class,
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
            DispatchAgentCommand::class,
            EndNativeCheckoutCommand::class,
            RecordRunCheckoutCommand::class,
            ShareNativeCheckoutCommand::class,
            RefuseProjectDockerCommand::class,
            ChangeProjectDockerCommand::class,
            GrantProjectDockerCommand::class,
            ReleaseProjectDockerCommand::class,
            CreateProjectCommand::class,
            UpdateProjectCommand::class,
            DeleteProjectCommand::class,
            CleanProjectLeftoverCommand::class,
            CreateProjectLinkCommand::class,
            LinkProjectFolderCommand::class,
            UpdateProjectLinkCommand::class,
            StartStorageInspectionCommand::class,
            RecordStorageInspectionCommand::class,
            StartInstallationInspectionCommand::class,
            RecordUnusedVolumesCommand::class,
            DeleteUnusedVolumesCommand::class,
            CreateProjectStorageCommand::class,
            UpdateStorageOperationCommand::class,
            RequestFolderAccessCommand::class,
            CancelFolderAccessCommand::class,
            ReconnectProjectStorageCommand::class,
            UnlinkProjectStorageCommand::class,
            CreateProjectCheckoutCommand::class,
            ReserveImportDestinationCommand::class,
            CreateStorageLockCommand::class,
            DeleteStorageLocksCommand::class,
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
        ];
    }

    #[Override]
    public function actionMarks(): array
    {
        $line = new MarkPreview(__('projects.mark.request'), Icon::Project);

        return [
            new ActionDefinition('projects', MarkStep::Request, $line, isDefault: true),
        ];
    }

    #[Override]
    public function tools(): array
    {
        return [
            DispatchAgentTool::class,
            IndexProjectsTool::class,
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
            DriverRunStarted::class => [
                LockFolderOfTerminal::class,
                RecordRunCheckout::class,
            ],
            NativeOccurrenceChanged::class => [
                ShareNativeCheckout::class,
                EndNativeCheckout::class,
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
            NewProjectSetupPage::class,
            LocalProjectSetupPage::class,
            ProjectsConnectedSetupPage::class,
            ReadySetupPage::class,
            ProjectsIndexPage::class,
            AddProjectPage::class,
            AddFolderProjectPage::class,
            AddNewProjectPage::class,
            AddLocalProjectPage::class,
            ProjectAddedPage::class,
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
            SettingDeclaration::number(
                RemakeableVolumeCleanup::WAITING_DAYS,
                __('projects.settings.label.remakeable_volume_days'),
                __('projects.settings.description.remakeable_volume_days'),
                SettingGroup::Domain,
                7,
                __('projects.settings.unit.days'),
            ),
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
        return Navigation::of(new NavigationItem('projects.index', __('projects.navigation.label'), Icon::Project, section: NavigationSection::Projects, position: 10));
    }

    #[Override]
    public function setupOptions(): array
    {
        return [
            FolderSetupOption::class,
            NewProjectSetupOption::class,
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
    public function instructionSources(): array
    {
        return [
            ProjectInstructionSource::class,
            DispatchInstructionSource::class,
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
            ScheduledJob::from(['job' => StopIdleProjectDocker::class, 'minutes' => 1]),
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
            ProjectChatMenuExtension::class,
            ProjectCheckoutMenuExtension::class,
        ];
    }

    #[Override]
    public function workingFolderSource(): string
    {
        return ProjectFolderSource::class;
    }
}
