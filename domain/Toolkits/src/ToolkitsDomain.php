<?php

declare(strict_types=1);

namespace Domain\Toolkits;

use App\Engine\Domains\Contracts\Domain;
use App\Engine\Domains\Contracts\ExtensionProvider;
use App\Engine\Domains\Contracts\RunningWorkSourceProvider;
use App\Engine\Domains\Contracts\ScheduledJobProvider;
use App\Engine\Domains\DependencyDeclaration;
use App\Engine\Domains\Navigation;
use App\Engine\Domains\NavigationItem;
use App\Engine\Domains\NavigationSection;
use App\Engine\Domains\ScheduledJob;
use App\Engine\Search\Contracts\SearchProvider;
use App\Engine\Search\ModelSearch;
use App\Enums\Icon;
use App\Http\Screens\Contracts\ScreenProvider;
use Domain\Toolkits\Commands\ArchiveToolkitEntry\ArchiveToolkitEntryCommand;
use Domain\Toolkits\Commands\CheckToolkitArchive\VerifyToolkitArchiveCommand;
use Domain\Toolkits\Commands\CopyToolkitEntry\CopyToolkitEntryCommand;
use Domain\Toolkits\Commands\CreateToolkitEntry\CreateToolkitEntryCommand;
use Domain\Toolkits\Commands\ImportToolkitArchive\ImportToolkitArchiveCommand;
use Domain\Toolkits\Commands\ImportToolkitCatalog\ImportToolkitCatalogueCommand;
use Domain\Toolkits\Commands\RecordArchiveFindings\RecordArchiveFindingsCommand;
use Domain\Toolkits\Commands\RecordToolkitAttempt\RecordToolkitAttemptCommand;
use Domain\Toolkits\Commands\RepairToolkitBuild\RepairToolkitBuildCommand;
use Domain\Toolkits\Commands\RequestToolkitBuild\RequestToolkitBuildCommand;
use Domain\Toolkits\Commands\ResumeToolkitBuild\ResumeToolkitBuildCommand;
use Domain\Toolkits\Commands\RetryToolkitBuild\RetryToolkitBuildCommand;
use Domain\Toolkits\Commands\UpdateToolkitEntry\UpdateToolkitEntryCommand;
use Domain\Toolkits\Http\Pages\ToolkitEntryShowPage;
use Domain\Toolkits\Http\Pages\ToolkitsIndexPage;
use Domain\Toolkits\Http\Pages\ToolShowPage;
use Domain\Toolkits\Http\Pages\ToolsPage;
use Domain\Toolkits\Images\RunningToolkitWork;
use Domain\Toolkits\Images\ToolkitImageSource;
use Domain\Toolkits\Jobs\ToolkitBuildRecovery;
use Domain\Toolkits\Jobs\ToolkitCatalogueRefresh;
use Domain\Toolkits\Mcp\Tools\ArchiveToolkitTool;
use Domain\Toolkits\Mcp\Tools\CopyToolkitTool;
use Domain\Toolkits\Mcp\Tools\CreateToolkitTool;
use Domain\Toolkits\Mcp\Tools\IndexToolkitsTool;
use Domain\Toolkits\Mcp\Tools\RetryToolkitBuildTool;
use Domain\Toolkits\Mcp\Tools\UpdateToolkitTool;
use Domain\Toolkits\Models\ToolkitEntry;
use Override;

/**
 * Toolkits: the command-line programs agents run, from a catalogue of kits and tools, and the images built with them.
 */
final readonly class ToolkitsDomain implements Domain, ExtensionProvider, RunningWorkSourceProvider, ScheduledJobProvider, ScreenProvider
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function title(): string
    {
        return __('toolkits.domain.title');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function description(): string
    {
        return __('toolkits.domain.description');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function dependencies(): DependencyDeclaration
    {
        return new DependencyDeclaration();
    }

    /**
     * The one class other domains read and write it through.
     *
     * @return class-string<Contracts\ToolkitsApi>
     */
    public function api(): string
    {
        return ToolkitsApi::class;
    }

    /**
     * {@inheritDoc}
     */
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
            ImportToolkitArchiveCommand::class,
            RecordArchiveFindingsCommand::class,
            RepairToolkitBuildCommand::class,
            ResumeToolkitBuildCommand::class,
            RetryToolkitBuildCommand::class,
            RequestToolkitBuildCommand::class,
            RecordToolkitAttemptCommand::class,
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function scheduledJobs(): array
    {
        return [new ScheduledJob(ToolkitCatalogueRefresh::class, 1), new ScheduledJob(ToolkitBuildRecovery::class, 1)];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function runningWorkSources(): array
    {
        return [RunningToolkitWork::class];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function tools(): array
    {
        return [
            IndexToolkitsTool::class,
            CreateToolkitTool::class,
            UpdateToolkitTool::class,
            CopyToolkitTool::class,
            ArchiveToolkitTool::class,
            RetryToolkitBuildTool::class,
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function listeners(): array
    {
        return [];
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
    public function screens(): array
    {
        return [ToolkitsIndexPage::class, ToolsPage::class, ToolShowPage::class, ToolkitEntryShowPage::class];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function recordTypes(): array
    {
        return ['toolkit' => ToolkitEntry::class];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function searchProvider(): SearchProvider
    {
        return new ModelSearch(ToolkitEntry::class);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function settings(): array
    {
        return [];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function states(): array
    {
        return [];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function navigation(): Navigation
    {
        return Navigation::of(
            new NavigationItem('toolkits.index', __('toolkits.title'), Icon::Toolbox, section: NavigationSection::Knowledge, position: 50),
        );
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function extensions(): array
    {
        return [ToolkitImageSource::class];
    }
}
