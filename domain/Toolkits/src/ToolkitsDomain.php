<?php

declare(strict_types=1);

namespace Domain\Toolkits;

use App\Engine\Domains\Contracts\Domain;
use App\Engine\Domains\Contracts\RunningWorkSourceProvider;
use App\Engine\Domains\Contracts\ScheduledJobProvider;
use App\Engine\Domains\DependencyDeclaration;
use App\Engine\Domains\Navigation;
use App\Engine\Domains\NavigationItem;
use App\Engine\Domains\NavigationSection;
use App\Engine\Domains\ScheduledJob;
use App\Engine\Drivers\Contracts\AgentImageSourceProvider;
use App\Engine\Search\Contracts\SearchProvider;
use App\Enums\Icon;
use App\Http\Pages\ActionDefinition;
use App\Http\Pages\Contracts\ActionMarkProvider;
use App\Http\Pages\Dto\MarkPreview;
use App\Http\Pages\Enums\MarkStep;
use App\Http\Screens\Contracts\ScreenProvider;
use Domain\Core\Actors\ActorsDomain;
use Domain\Profiles\Events\ProfileEvent;
use Domain\Profiles\ProfilesDomain;
use Domain\Toolkits\Commands\ArchiveToolkitEntry\ArchiveToolkitEntryCommand;
use Domain\Toolkits\Commands\ArrangeToolkitSelection\ArrangeToolkitSelectionCommand;
use Domain\Toolkits\Commands\CheckToolkitArchive\VerifyToolkitArchiveCommand;
use Domain\Toolkits\Commands\CopyToolkitEntry\CopyToolkitEntryCommand;
use Domain\Toolkits\Commands\CreateToolkitEntry\CreateToolkitEntryCommand;
use Domain\Toolkits\Commands\ImportToolkitArchive\ImportToolkitArchiveCommand;
use Domain\Toolkits\Commands\ImportToolkitCatalog\ImportToolkitCatalogueCommand;
use Domain\Toolkits\Commands\ReconcileToolkitSelection\ReconcileToolkitSelectionCommand;
use Domain\Toolkits\Commands\RecordArchiveFindings\RecordArchiveFindingsCommand;
use Domain\Toolkits\Commands\RecordToolkitAttempt\RecordToolkitAttemptCommand;
use Domain\Toolkits\Commands\RepairToolkitBuild\RepairToolkitBuildCommand;
use Domain\Toolkits\Commands\ResumeToolkitBuild\ResumeToolkitBuildCommand;
use Domain\Toolkits\Commands\RetryToolkitBuild\RetryToolkitBuildCommand;
use Domain\Toolkits\Commands\SaveToolkitSelection\SaveToolkitSelectionCommand;
use Domain\Toolkits\Commands\UpdateToolkitEntry\UpdateToolkitEntryCommand;
use Domain\Toolkits\Http\Pages\ImageShowPage;
use Domain\Toolkits\Http\Pages\NewImagePage;
use Domain\Toolkits\Http\Pages\ToolkitCataloguePage;
use Domain\Toolkits\Http\Pages\ToolkitEntryShowPage;
use Domain\Toolkits\Http\Pages\ToolkitsIndexPage;
use Domain\Toolkits\Http\Pages\ToolShowPage;
use Domain\Toolkits\Http\Pages\ToolsPage;
use Domain\Toolkits\Images\ProfileImageSource;
use Domain\Toolkits\Images\RunningToolkitWork;
use Domain\Toolkits\Jobs\ToolkitBuildRecovery;
use Domain\Toolkits\Jobs\ToolkitCatalogueRefresh;
use Domain\Toolkits\Listeners\ReconcileProfileSelection;
use Domain\Toolkits\Mcp\Tools\ArchiveToolkitTool;
use Domain\Toolkits\Mcp\Tools\CopyToolkitTool;
use Domain\Toolkits\Mcp\Tools\CreateToolkitTool;
use Domain\Toolkits\Mcp\Tools\IndexToolkitImagesTool;
use Domain\Toolkits\Mcp\Tools\IndexToolkitsTool;
use Domain\Toolkits\Mcp\Tools\RetryToolkitBuildTool;
use Domain\Toolkits\Mcp\Tools\SaveToolkitSelectionTool;
use Domain\Toolkits\Mcp\Tools\UpdateToolkitTool;
use Domain\Toolkits\Models\ToolkitEntry;
use Override;

/**
 * Toolkits: the command-line programs each profile chooses for its agents, from a catalogue of kits and tools.
 */
final readonly class ToolkitsDomain implements ActionMarkProvider, AgentImageSourceProvider, Domain, RunningWorkSourceProvider, ScheduledJobProvider, ScreenProvider
{
    #[Override]
    public function title(): string
    {
        return __('toolkits.domain.title');
    }

    #[Override]
    public function description(): string
    {
        return __('toolkits.domain.description');
    }

    #[Override]
    public function dependencies(): DependencyDeclaration
    {
        return new DependencyDeclaration(
            required: [
                ProfilesDomain::class,
                ActorsDomain::class,
            ],
        );
    }

    #[Override]
    public function api(): string
    {
        return ToolkitsApi::class;
    }

    #[Override]
    public function commands(): array
    {
        return [
            CreateToolkitEntryCommand::class,
            UpdateToolkitEntryCommand::class,
            VerifyToolkitArchiveCommand::class,
            CopyToolkitEntryCommand::class,
            ArchiveToolkitEntryCommand::class,
            ImportToolkitCatalogueCommand::class,
            SaveToolkitSelectionCommand::class,
            ArrangeToolkitSelectionCommand::class,
            ReconcileToolkitSelectionCommand::class,
            ImportToolkitArchiveCommand::class,
            RecordArchiveFindingsCommand::class,
            RepairToolkitBuildCommand::class,
            ResumeToolkitBuildCommand::class,
            RetryToolkitBuildCommand::class,
            RecordToolkitAttemptCommand::class,
        ];
    }

    #[Override]
    public function scheduledJobs(): array
    {
        return [
            ScheduledJob::from(['job' => ToolkitCatalogueRefresh::class, 'minutes' => 1]),
            ScheduledJob::from(['job' => ToolkitBuildRecovery::class, 'minutes' => 1]),
        ];
    }

    #[Override]
    public function agentImageSources(): array
    {
        return [
            ProfileImageSource::class,
        ];
    }

    #[Override]
    public function runningWorkSources(): array
    {
        return [
            RunningToolkitWork::class,
        ];
    }

    #[Override]
    public function actionMarks(): array
    {
        $line = new MarkPreview(__('toolkits.mark.request'), Icon::Toolbox);

        return [
            new ActionDefinition('toolkits', MarkStep::Request, $line, isDefault: true),
        ];
    }

    #[Override]
    public function tools(): array
    {
        return [
            IndexToolkitsTool::class,
            IndexToolkitImagesTool::class,
            CreateToolkitTool::class,
            UpdateToolkitTool::class,
            CopyToolkitTool::class,
            ArchiveToolkitTool::class,
            SaveToolkitSelectionTool::class,
            RetryToolkitBuildTool::class,
        ];
    }

    #[Override]
    public function listeners(): array
    {
        return [
            ProfileEvent::class => [
                ReconcileProfileSelection::class,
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
        return [];
    }

    #[Override]
    public function screens(): array
    {
        return [
            ToolkitsIndexPage::class,
            NewImagePage::class,
            ImageShowPage::class,
            ToolkitCataloguePage::class,
            ToolsPage::class,
            ToolShowPage::class,
            ToolkitEntryShowPage::class,
        ];
    }

    #[Override]
    public function recordTypes(): array
    {
        return [
            'toolkit' => ToolkitEntry::class,
        ];
    }

    #[Override]
    public function searchProvider(): SearchProvider
    {
        return new ToolkitSearch();
    }

    #[Override]
    public function settings(): array
    {
        return [];
    }

    #[Override]
    public function states(): array
    {
        return [];
    }

    #[Override]
    public function navigation(): Navigation
    {
        return Navigation::of(new NavigationItem('toolkits.index', __('toolkits.title'), Icon::Toolbox, section: NavigationSection::Knowledge, position: 50));
    }
}
