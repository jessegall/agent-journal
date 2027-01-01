<?php

declare(strict_types=1);

namespace Domain\Plugins;

use App\Engine\Domains\Attributes\Registers;
use App\Engine\Domains\Contracts\Domain;
use App\Engine\Domains\DependencyDeclaration;
use App\Engine\Domains\Navigation;
use App\Engine\Domains\NavigationItem;
use App\Engine\Domains\NavigationSection;
use App\Engine\Publishing\Attributes\Publishes;
use App\Engine\Settings\SettingDeclaration;
use App\Enums\Icon;
use Domain\Chat\ChatDomain;
use Domain\Core\Agents\AgentsDomain;
use Domain\Core\Inboxes\InboxesDomain;
use Domain\Plugins\Commands\ApplyPluginRelease\ApplyPluginReleaseCommand;
use Domain\Plugins\Commands\ApprovePluginProposal\ApprovePluginProposalCommand;
use Domain\Plugins\Commands\ApprovePluginRelease\ApprovePluginReleaseCommand;
use Domain\Plugins\Commands\CancelPluginCheck\CancelPluginCheckCommand;
use Domain\Plugins\Commands\CancelPluginReview\CancelPluginReviewCommand;
use Domain\Plugins\Commands\ChangeProjectPluginAccess\ChangeProjectPluginAccessCommand;
use Domain\Plugins\Commands\ChangeProjectPluginSettings\ChangeProjectPluginSettingsCommand;
use Domain\Plugins\Commands\CheckPluginUpdate\CheckPluginUpdateCommand;
use Domain\Plugins\Commands\CreatePluginProposal\CreatePluginProposalCommand;
use Domain\Plugins\Commands\DeletePlugin\DeletePluginCommand;
use Domain\Plugins\Commands\EndPluginCheck\EndPluginCheckCommand;
use Domain\Plugins\Commands\EndPluginReview\EndPluginReviewCommand;
use Domain\Plugins\Commands\FailPluginCheck\FailPluginCheckCommand;
use Domain\Plugins\Commands\FailQueuedPluginCheck\FailQueuedPluginCheckCommand;
use Domain\Plugins\Commands\FillProjectFolders\FillProjectFoldersCommand;
use Domain\Plugins\Commands\FinishPluginUpdateCheck\FinishPluginUpdateCheckCommand;
use Domain\Plugins\Commands\ForgetProject\ForgetProjectCommand;
use Domain\Plugins\Commands\GiveFindings\GiveFindingsCommand;
use Domain\Plugins\Commands\GivePluginReview\GivePluginReviewCommand;
use Domain\Plugins\Commands\LoadPluginProposal\LoadPluginProposalCommand;
use Domain\Plugins\Commands\MakeDashboard\MakeDashboardCommand;
use Domain\Plugins\Commands\PressDashboardButton\PressDashboardButtonCommand;
use Domain\Plugins\Commands\RefusePluginProposal\RefusePluginProposalCommand;
use Domain\Plugins\Commands\RestoreProjectPlugin\RestoreProjectPluginCommand;
use Domain\Plugins\Commands\RetryPluginCheck\RetryPluginCheckCommand;
use Domain\Plugins\Commands\RevokePluginRelease\RevokePluginReleaseCommand;
use Domain\Plugins\Commands\ScheduleAdvisoryCheck\ScheduleAdvisoryCheckCommand;
use Domain\Plugins\Commands\SearchFoldersAgain\SearchFoldersAgainCommand;
use Domain\Plugins\Commands\StagePluginRelease\StagePluginReleaseCommand;
use Domain\Plugins\Commands\StartFolderSearch\StartFolderSearchCommand;
use Domain\Plugins\Commands\StartPluginCheck\StartPluginCheckCommand;
use Domain\Plugins\Commands\StartPluginReview\StartPluginReviewCommand;
use Domain\Plugins\Commands\StartToolRun\StartToolRunCommand;
use Domain\Plugins\Commands\StartWholeRun\StartWholeRunCommand;
use Domain\Plugins\Commands\StopDashboardButton\StopDashboardButtonCommand;
use Domain\Plugins\Commands\SwitchPluginOff\SwitchPluginOffCommand;
use Domain\Plugins\Commands\SwitchPluginOn\SwitchPluginOnCommand;
use Domain\Plugins\Commands\UpdateProjectPlugin\UpdateProjectPluginCommand;
use Domain\Plugins\Commands\UpdateProjectPluginReview\UpdateProjectPluginReviewCommand;
use Domain\Plugins\Events\PluginDeleted;
use Domain\Plugins\Events\PluginReleaseRevoked;
use Domain\Plugins\Events\ProjectPluginSwitched;
use Domain\Plugins\Events\ProjectPluginUpdated;
use Domain\Plugins\Http\Menus\DashboardChatMenuExtension;
use Domain\Plugins\Http\Menus\PluginMenu;
use Domain\Plugins\Http\Pages\ChatDashboardPage;
use Domain\Plugins\Http\Pages\PluginAddFolderPage;
use Domain\Plugins\Http\Pages\PluginAddGitPage;
use Domain\Plugins\Http\Pages\PluginAddIncludedPage;
use Domain\Plugins\Http\Pages\PluginAddListPage;
use Domain\Plugins\Http\Pages\PluginFindingsPage;
use Domain\Plugins\Http\Pages\PluginProjectPage;
use Domain\Plugins\Http\Pages\PluginReviewPage;
use Domain\Plugins\Http\Pages\PluginRunPage;
use Domain\Plugins\Http\Pages\PluginShowPage;
use Domain\Plugins\Http\Pages\PluginsIndexPage;
use Domain\Plugins\Http\Pages\PluginUpdatePage;
use Domain\Plugins\Http\Pages\ProjectDashboardPage;
use Domain\Plugins\Http\PluginProposalCard;
use Domain\Plugins\Http\ProjectDashboardsPart;
use Domain\Plugins\Jobs\EndEachFinishedReview;
use Domain\Plugins\Jobs\FolderSearchStarter;
use Domain\Plugins\Jobs\RecoverPluginCheckRuns;
use Domain\Plugins\Jobs\StartDueDashboards;
use Domain\Plugins\Jobs\UnusedSnapshotCleaner;
use Domain\Plugins\Jobs\WholeRunStarter;
use Domain\Plugins\Listeners\ForgetChecksOfDeletedProject;
use Domain\Plugins\Listeners\RefreshPluginProfiles;
use Domain\Plugins\Mcp\PluginToolExtension;
use Domain\Plugins\Mcp\Tools\ApprovePluginReleaseTool;
use Domain\Plugins\Mcp\Tools\CompareProjectPluginTool;
use Domain\Plugins\Mcp\Tools\CreatePluginProposalTool;
use Domain\Plugins\Mcp\Tools\GivePluginReviewTool;
use Domain\Plugins\Mcp\Tools\IndexPluginFilesTool;
use Domain\Plugins\Mcp\Tools\IndexPluginSourcesTool;
use Domain\Plugins\Mcp\Tools\IndexPluginsTool;
use Domain\Plugins\Mcp\Tools\ReadPluginCheckTool;
use Domain\Plugins\Mcp\Tools\ReadPluginFileTool;
use Domain\Plugins\Mcp\Tools\ReadPluginReleaseTool;
use Domain\Plugins\Mcp\Tools\RestoreProjectPluginTool;
use Domain\Plugins\Mcp\Tools\StagePluginReleaseTool;
use Domain\Plugins\Mcp\Tools\StartPluginCheckTool;
use Domain\Plugins\Mcp\Tools\UpdateProjectPluginAccessTool;
use Domain\Plugins\Mcp\Tools\UpdateProjectPluginSettingsTool;
use Domain\Plugins\Mcp\Tools\UpdateProjectPluginTool;
use Domain\Plugins\Models\FindingTask;
use Domain\Plugins\Models\Plugin;
use Domain\Plugins\Models\PluginCheckRun;
use Domain\Plugins\Models\PluginDashboard;
use Domain\Plugins\Models\PluginFileList;
use Domain\Plugins\Models\PluginFinding;
use Domain\Plugins\Models\PluginProposal;
use Domain\Plugins\Models\PluginRelease;
use Domain\Plugins\Models\PluginReview;
use Domain\Plugins\Models\ProjectPlugin;
use Domain\Plugins\Publishing\PluginSkillSource;
use Domain\Plugins\States\PluginCheckState;
use Domain\Plugins\States\PluginRootState;
use Domain\Plugins\Support\CheckWork;
use Domain\Plugins\Support\JournalReviewChatStarter;
use Domain\Plugins\Support\JournalTaskWriter;
use Domain\Plugins\Support\PluginHelpSource;
use Domain\Plugins\Support\PluginProfileSource;
use Domain\Plugins\Support\PluginImageSource;
use Domain\Plugins\Support\PluginReleaseDisk;
use Domain\Plugins\Support\PluginToolGroupSource;
use Domain\Plugins\Support\WaitingPluginSource;
use Domain\Plugins\Triggers\BeforePlugin;
use Domain\Profiles\ProfilesDomain;
use Domain\Projects\Events\ProjectDeleted;
use Domain\Projects\ProjectsDomain;
use Domain\Tasks\TasksDomain;
use Override;

/**
 * The Plugins domain: packages the journal owner approves to an exact release, switched on project by project. The
 * journal works the same with it off.
 */
#[Publishes(
    PluginDeleted::class,
    ProjectPluginSwitched::class,
    ProjectPluginUpdated::class,
    PluginReleaseRevoked::class,
)]
#[Registers(
    models: [
        'plugin' => Plugin::class,
        'plugin-release' => PluginRelease::class,
        'project-plugin' => ProjectPlugin::class,
        'plugin-file-list' => PluginFileList::class,
        'plugin-check-run' => PluginCheckRun::class,
        'plugin-finding' => PluginFinding::class,
        'finding-task' => FindingTask::class,
        'plugin-review' => PluginReview::class,
        'plugin-dashboard' => PluginDashboard::class,
        'plugin-proposal' => PluginProposal::class,
    ],
    commands: [
        StagePluginReleaseCommand::class,
        CheckPluginUpdateCommand::class,
        FinishPluginUpdateCheckCommand::class,
        DeletePluginCommand::class,
        ApprovePluginReleaseCommand::class,
        CreatePluginProposalCommand::class,
        LoadPluginProposalCommand::class,
        ApprovePluginProposalCommand::class,
        RefusePluginProposalCommand::class,
        SwitchPluginOnCommand::class,
        ForgetProjectCommand::class,
        SwitchPluginOffCommand::class,
        RevokePluginReleaseCommand::class,
        StartPluginCheckCommand::class,
        StartToolRunCommand::class,
        StartWholeRunCommand::class,
        FillProjectFoldersCommand::class,
        StartFolderSearchCommand::class,
        SearchFoldersAgainCommand::class,
        CancelPluginCheckCommand::class,
        EndPluginCheckCommand::class,
        FailPluginCheckCommand::class,
        FailQueuedPluginCheckCommand::class,
        RetryPluginCheckCommand::class,
        UpdateProjectPluginCommand::class,
        ApplyPluginReleaseCommand::class,
        ChangeProjectPluginAccessCommand::class,
        RestoreProjectPluginCommand::class,
        ScheduleAdvisoryCheckCommand::class,
        ChangeProjectPluginSettingsCommand::class,
        GiveFindingsCommand::class,
        UpdateProjectPluginReviewCommand::class,
        StartPluginReviewCommand::class,
        GivePluginReviewCommand::class,
        CancelPluginReviewCommand::class,
        EndPluginReviewCommand::class,
        MakeDashboardCommand::class,
        PressDashboardButtonCommand::class,
        StopDashboardButtonCommand::class,
    ],
    pages: [
        PluginsIndexPage::class,
        PluginAddIncludedPage::class,
        PluginAddGitPage::class,
        PluginAddFolderPage::class,
        PluginAddListPage::class,
        PluginReviewPage::class,
        PluginShowPage::class,
        PluginProjectPage::class,
        PluginUpdatePage::class,
        ProjectDashboardPage::class,
        ChatDashboardPage::class,
        PluginRunPage::class,
        PluginFindingsPage::class,
    ],
    extensions: [
        WaitingPluginSource::class,
        PluginToolExtension::class,
        PluginToolGroupSource::class,
        PluginHelpSource::class,
        PluginCheckRun::class,
        PluginSkillSource::class,
        RecoverPluginCheckRuns::class,
        UnusedSnapshotCleaner::class,
        WholeRunStarter::class,
        FolderSearchStarter::class,
        JournalTaskWriter::class,
        JournalReviewChatStarter::class,
        EndEachFinishedReview::class,
        StartDueDashboards::class,
        ProjectDashboardsPart::class,
        DashboardChatMenuExtension::class,
        PluginMenu::class,
        CheckWork::class,
        PluginReleaseDisk::class,
        PluginProposalCard::class,
        PluginProfileSource::class,
        BeforePlugin::class,
        PluginImageSource::class,
    ],
    states: [PluginRootState::class, PluginCheckState::class],
    tools: [
        IndexPluginsTool::class,
        StartPluginCheckTool::class,
        ReadPluginCheckTool::class,
        IndexPluginFilesTool::class,
        ReadPluginFileTool::class,
        GivePluginReviewTool::class,
        IndexPluginSourcesTool::class,
        CreatePluginProposalTool::class,
        StagePluginReleaseTool::class,
        ReadPluginReleaseTool::class,
        ApprovePluginReleaseTool::class,
        CompareProjectPluginTool::class,
        UpdateProjectPluginTool::class,
        UpdateProjectPluginAccessTool::class,
        RestoreProjectPluginTool::class,
        UpdateProjectPluginSettingsTool::class,
    ],
)]
final readonly class PluginsDomain implements Domain
{
    #[Override]
    public function title(): string
    {
        return __('plugins.domain.title');
    }

    #[Override]
    public function description(): string
    {
        return __('plugins.domain.description');
    }

    #[Override]
    public function dependencies(): DependencyDeclaration
    {
        return new DependencyDeclaration(
            required: [ProjectsDomain::class, AgentsDomain::class, InboxesDomain::class],
            optional: [TasksDomain::class, ChatDomain::class, ProfilesDomain::class],
        );
    }

    #[Override]
    public function listeners(): array
    {
        return [
            ProjectDeleted::class => [ForgetChecksOfDeletedProject::class],
            ProjectPluginSwitched::class => [RefreshPluginProfiles::class],
            ProjectPluginUpdated::class => [RefreshPluginProfiles::class],
            PluginReleaseRevoked::class => [RefreshPluginProfiles::class],
            PluginDeleted::class => [RefreshPluginProfiles::class],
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
            SettingDeclaration::number(
                PluginCheckRun::KEPT,
                __('plugins.settings.check_runs_kept.label'),
                __('plugins.settings.check_runs_kept.description'),
                PluginCheckRun::KEPT_DEFAULT,
                __('plugins.settings.check_runs_kept.unit'),
            ),
        ];
    }

    #[Override]
    public function navigation(): Navigation
    {
        return Navigation::of(
            new NavigationItem(
                'plugins.index',
                __('plugins.navigation.label'),
                Icon::Plug,
                section: NavigationSection::Knowledge,
                position: 55,
                words: [__('plugins.navigation.words')],
            ),
        );
    }
}
