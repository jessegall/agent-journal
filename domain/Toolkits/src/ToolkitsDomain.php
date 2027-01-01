<?php

declare(strict_types=1);

namespace Domain\Toolkits;

use App\Engine\Domains\Attributes\Registers;
use App\Engine\Domains\Contracts\Domain;
use App\Engine\Domains\DependencyDeclaration;
use App\Engine\Domains\Navigation;
use App\Engine\Domains\NavigationItem;
use App\Engine\Domains\NavigationSection;
use App\Engine\Sessions\Events\DriverImageBuildFailed;
use App\Engine\Sessions\Events\DriverImagePublished;
use App\Enums\Icon;
use Domain\Chat\ChatDomain;
use Domain\Core\Agents\AgentsDomain;
use Domain\Core\Inboxes\InboxesDomain;
use Domain\Toolkits\Archives\ArchiveInspector;
use Domain\Toolkits\Commands\AddAgentProgram\AddAgentProgramCommand;
use Domain\Toolkits\Commands\AnswerAgentProgram\AnswerAgentProgramCommand;
use Domain\Toolkits\Commands\ApproveImageProposal\ApproveImageProposalCommand;
use Domain\Toolkits\Commands\ArchiveToolkitEntry\ArchiveToolkitEntryCommand;
use Domain\Toolkits\Commands\BuildToolkitImage\BuildToolkitImageCommand;
use Domain\Toolkits\Commands\ChooseAgentImage\ChooseAgentImageCommand;
use Domain\Toolkits\Commands\ClaimToolkitBuild\ClaimToolkitBuildCommand;
use Domain\Toolkits\Commands\CopyToolkitEntry\CopyToolkitEntryCommand;
use Domain\Toolkits\Commands\CreateToolkitEntry\CreateToolkitEntryCommand;
use Domain\Toolkits\Commands\CreateToolkitImage\CreateToolkitImageCommand;
use Domain\Toolkits\Commands\DeclineImageProposal\DeclineImageProposalCommand;
use Domain\Toolkits\Commands\DeleteToolkitImage\DeleteToolkitImageCommand;
use Domain\Toolkits\Commands\FinishToolkitAttempt\FinishToolkitAttemptCommand;
use Domain\Toolkits\Commands\ImportToolkitArchive\ImportToolkitArchiveCommand;
use Domain\Toolkits\Commands\ImportToolkitCatalogue\ImportToolkitCatalogueCommand;
use Domain\Toolkits\Commands\MarkImageOutdated\MarkImageOutdatedCommand;
use Domain\Toolkits\Commands\ProposeImageTool\ProposeImageToolCommand;
use Domain\Toolkits\Commands\ProposeStoredLines\ProposeStoredLinesCommand;
use Domain\Toolkits\Commands\RecordArchiveFindings\RecordArchiveFindingsCommand;
use Domain\Toolkits\Commands\RecordBuildStep\RecordBuildStepCommand;
use Domain\Toolkits\Commands\RecordProgramProbe\RecordProgramProbeCommand;
use Domain\Toolkits\Commands\RepairToolkitBuild\RepairToolkitBuildCommand;
use Domain\Toolkits\Commands\SealToolkitBuild\SealToolkitBuildCommand;
use Domain\Toolkits\Commands\RequestToolkitBuild\RequestToolkitBuildCommand;
use Domain\Toolkits\Commands\ResumeToolkitBuild\ResumeToolkitBuildCommand;
use Domain\Toolkits\Commands\RetakeToolkitBuild\RetakeToolkitBuildCommand;
use Domain\Toolkits\Commands\RetryToolkitBuild\RetryToolkitBuildCommand;
use Domain\Toolkits\Commands\ReturnToolkitBuild\ReturnToolkitBuildCommand;
use Domain\Toolkits\Commands\SaveCustomTool\SaveCustomToolCommand;
use Domain\Toolkits\Commands\TestCustomTool\TestCustomToolCommand;
use Domain\Toolkits\Commands\UpdateToolkitEntry\UpdateToolkitEntryCommand;
use Domain\Toolkits\Commands\UpdateToolkitImage\UpdateToolkitImageCommand;
use Domain\Toolkits\Commands\VerifyToolkitArchive\VerifyToolkitArchiveCommand;
use Domain\Toolkits\Http\Extensions\NewAgentImage;
use Domain\Toolkits\Http\ImageProposalCard;
use Domain\Toolkits\Http\Pages\ImageShowPage;
use Domain\Toolkits\Http\Pages\ImagesIndexPage;
use Domain\Toolkits\Http\Pages\ToolkitEntryShowPage;
use Domain\Toolkits\Http\Pages\ToolkitsIndexPage;
use Domain\Toolkits\Http\Pages\ToolShowPage;
use Domain\Toolkits\Http\Pages\ToolsPage;
use Domain\Toolkits\Images\ReleaseFileDownloader;
use Domain\Toolkits\Images\RunningToolkitWork;
use Domain\Toolkits\Images\ToolkitImageBuilder;
use Domain\Toolkits\Images\ToolkitImageSource;
use Domain\Toolkits\Images\UsedToolkitImages;
use Domain\Toolkits\Jobs\ToolkitBuildRecovery;
use Domain\Toolkits\Jobs\ToolkitCatalogueRefresh;
use Domain\Toolkits\Listeners\BuildLiveImages;
use Domain\Toolkits\Listeners\FailAgentProgramsOfUnbuiltImage;
use Domain\Toolkits\Mcp\Tools\ArchiveToolkitTool;
use Domain\Toolkits\Mcp\Tools\BuildToolkitImageTool;
use Domain\Toolkits\Mcp\Tools\CopyToolkitTool;
use Domain\Toolkits\Mcp\Tools\CreateToolkitImageTool;
use Domain\Toolkits\Mcp\Tools\CreateToolkitTool;
use Domain\Toolkits\Mcp\Tools\DeleteToolkitImageTool;
use Domain\Toolkits\Mcp\Tools\IndexToolkitImagesTool;
use Domain\Toolkits\Mcp\Tools\IndexToolkitsTool;
use Domain\Toolkits\Mcp\Tools\RetryToolkitBuildTool;
use Domain\Toolkits\Mcp\Tools\SaveCustomToolTool;
use Domain\Toolkits\Mcp\Tools\UpdateToolkitImageTool;
use Domain\Toolkits\Mcp\Tools\UpdateToolkitTool;
use Domain\Toolkits\Models\ToolkitEntry;
use Domain\Toolkits\Models\ToolkitImage;
use Domain\Toolkits\Models\ToolkitImageProposal;
use Domain\Toolkits\States\ToolkitsRootState;
use Domain\Toolkits\Support\OutdatedImageGauge;
use Domain\Toolkits\Support\ProgramImageChoiceSource;
use Domain\Toolkits\Support\WaitingImageProposalSource;
use Override;

/**
 * Toolkits: the command-line programs agents run, from a catalogue of kits and tools, and the images built with them.
 */
#[Registers(
    models: [
        'toolkit' => ToolkitEntry::class,
        'toolkit_image' => ToolkitImage::class,
        'toolkit-image-proposal' => ToolkitImageProposal::class,
    ],
    commands: [
        CreateToolkitEntryCommand::class,
        UpdateToolkitEntryCommand::class,
        VerifyToolkitArchiveCommand::class,
        CopyToolkitEntryCommand::class,
        ArchiveToolkitEntryCommand::class,
        ImportToolkitCatalogueCommand::class,
        ImportToolkitArchiveCommand::class,
        RecordArchiveFindingsCommand::class,
        RepairToolkitBuildCommand::class,
        SealToolkitBuildCommand::class,
        ResumeToolkitBuildCommand::class,
        RetakeToolkitBuildCommand::class,
        ReturnToolkitBuildCommand::class,
        RetryToolkitBuildCommand::class,
        RequestToolkitBuildCommand::class,
        ClaimToolkitBuildCommand::class,
        RecordBuildStepCommand::class,
        RecordProgramProbeCommand::class,
        FinishToolkitAttemptCommand::class,
        CreateToolkitImageCommand::class,
        UpdateToolkitImageCommand::class,
        DeleteToolkitImageCommand::class,
        ChooseAgentImageCommand::class,
        AddAgentProgramCommand::class,
        AnswerAgentProgramCommand::class,
        MarkImageOutdatedCommand::class,
        BuildToolkitImageCommand::class,
        SaveCustomToolCommand::class,
        ProposeImageToolCommand::class,
        ProposeStoredLinesCommand::class,
        ApproveImageProposalCommand::class,
        DeclineImageProposalCommand::class,
        TestCustomToolCommand::class,
    ],
    tools: [
        IndexToolkitsTool::class,
        CreateToolkitTool::class,
        UpdateToolkitTool::class,
        CopyToolkitTool::class,
        ArchiveToolkitTool::class,
        RetryToolkitBuildTool::class,
        IndexToolkitImagesTool::class,
        CreateToolkitImageTool::class,
        UpdateToolkitImageTool::class,
        SaveCustomToolTool::class,
        DeleteToolkitImageTool::class,
        BuildToolkitImageTool::class,
    ],
    pages: [
        ImagesIndexPage::class,
        ImageShowPage::class,
        ToolkitsIndexPage::class,
        ToolsPage::class,
        ToolShowPage::class,
        ToolkitEntryShowPage::class,
    ],
    extensions: [
        RunningToolkitWork::class,
        ToolkitImageSource::class,
        UsedToolkitImages::class,
        OutdatedImageGauge::class,
        ToolkitCatalogueRefresh::class,
        ToolkitBuildRecovery::class,
        NewAgentImage::class,
        ReleaseFileDownloader::class,
        ArchiveInspector::class,
        ToolkitImageBuilder::class,
        ProgramImageChoiceSource::class,
        WaitingImageProposalSource::class,
        ImageProposalCard::class,
    ],
    states: [ToolkitsRootState::class],
)]
final readonly class ToolkitsDomain implements Domain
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
        return new DependencyDeclaration(
            required: [AgentsDomain::class, InboxesDomain::class],
            optional: [ChatDomain::class],
        );
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function listeners(): array
    {
        return [
            DriverImageBuildFailed::class => [FailAgentProgramsOfUnbuiltImage::class],
            DriverImagePublished::class => [BuildLiveImages::class],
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
        return [];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function navigation(): Navigation
    {
        return Navigation::of(
            new NavigationItem(
                'toolkits.images.index',
                __('toolkits.title'),
                Icon::Toolbox,
                section: NavigationSection::Knowledge,
                position: 50,
                tabRoutes: ['toolkits.index'],
                words: [__('toolkits.navigation.words')],
            ),
        );
    }
}
