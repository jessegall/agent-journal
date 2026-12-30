<?php

declare(strict_types=1);

namespace Domain\Projects\Http\Pages;

use App\Engine\Data\PageComponentData;
use App\Engine\Options\Option;
use App\Http\Attributes\DataResolver;
use App\Http\Attributes\Dialog;
use App\Http\Attributes\RecordReader;
use App\Http\Data\RecordReaderData;
use App\Http\Layouts\Concerns\HasRecordReader;
use App\Http\Layouts\Concerns\SendsRecordParts;
use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\Route;
use Domain\Projects\Data\ProjectCopySettingsData;
use Domain\Projects\Data\ProjectPageData;
use Domain\Projects\Http\Dialogs\CheckoutChangesDialog;
use Domain\Projects\Http\Dialogs\DeleteStorageDialog;
use Domain\Projects\Http\Layouts\ProjectsPageLayout;
use Domain\Projects\Http\Requests\ProjectRequest;
use Domain\Projects\Http\Requests\ProjectShowRequest;
use Domain\Projects\Http\Support\ProjectCopySettingsReader;
use Domain\Projects\Http\Support\ProjectPageReader;
use Inertia\LiveProp;
use Override;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One project beside the list. Opening it changes nothing.
 */
#[TypeScript]
#[PageRequest(ProjectShowRequest::class)]
#[Route('/projects/{project}', 'projects.show')]
#[Dialog(CheckoutChangesDialog::class, DeleteStorageDialog::class)]
final class ProjectShowPage extends ProjectsPageLayout
{
    use HasRecordReader;
    use SendsRecordParts;

    #[Hidden, FromContainer(ProjectRequest::class)]
    public ProjectRequest $request;

    #[RecordReader(ProjectRequest::class)]
    public LiveProp|RecordReaderData $reader;

    #[Hidden, FromContainer(ProjectPageReader::class)]
    public ProjectPageReader $pages;

    #[Hidden, FromContainer(ProjectCopySettingsReader::class)]
    public ProjectCopySettingsReader $copyReader;

    /**
     * @var LiveProp|Option<ProjectCopySettingsData>
     */
    #[Computed]
    public LiveProp|Option $copySettings {
        get => DataResolver::liveReadWithLateEvents($this->copyReader->read(...), $this->copyReader->reloadEvents(...));
    }

    /**
     * The sections of the project, read again after each event of a domain that shows something in them.
     */
    #[Computed]
    public LiveProp|ProjectPageData $sections {
        get => DataResolver::liveReadWithLateEvents($this->readSections(...), $this->sectionEvents(...));
    }

    /**
     * Whether the machine the project's agents work on is connected. The page reads it at an interval, as no event is
     * raised when a machine goes offline.
     */
    #[Computed]
    public ClosureLazy|bool $isMachineOnline {
        get => DataResolver::lazyReadOf(fn (): bool => $this->pages->isMachineOnline($this->request->project()));
    }

    /**
     * The project's own reader, with its sections in place of the lines of the record.
     *
     * @return Option<PageComponentData>
     */
    #[Override]
    protected function slotComponent(): Option
    {
        return self::relativeComponent('components/reader/ProjectReader');
    }

    /**
     * What the page shows of the project.
     */
    private function readSections(): ProjectPageData
    {
        return $this->pages->read($this->request->project());
    }

    /**
     * The broadcasts after which the sections are read again.
     *
     * @return list<string>
     */
    private function sectionEvents(): array
    {
        return $this->pages->reloadEvents($this->request->project());
    }
}
