<?php

declare(strict_types=1);

namespace Domain\Automation\Http\Pages;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Records\RecordReference;
use App\Engine\Sessions\Events\DriverRunShownEvent;
use App\Http\AppContext\BreadcrumbData;
use App\Http\Attributes\DataResolver;
use App\Http\Pages\PageObject;
use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\Route;
use App\Http\Screens\Contracts\Screen;
use Domain\Automation\Data\AutomationDraftData;
use Domain\Automation\Data\AutomationRunItemData;
use Domain\Automation\Events\AutomationDraftEvent;
use Domain\Automation\Events\AutomationDraftsEvent;
use Domain\Automation\Events\AutomationEvent;
use Domain\Automation\Http\Requests\AutomationDraftRequest;
use Domain\Automation\Http\Resolvers\AutomationDraftReader;
use Domain\Automation\Http\Support\AutomationHistoryReader;
use Domain\Automation\Models\Automation;
use Domain\Automation\Models\AutomationDraft;
use Inertia\LiveProp;
use Override;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A draft on a page of its own: what is filled in, each value changed where it stands, and what is left.
 */
#[TypeScript]
#[PageRequest(AutomationDraftRequest::class)]
#[Policy(AutomationDraft::class, Authorize::Read)]
#[Route('/automations/{draft}/draft', 'automation_drafts.show')]
final class AutomationDraftPage extends PageObject implements Screen
{
    #[Hidden, FromContainer(AutomationDraftRequest::class)]
    public AutomationDraftRequest $request;

    #[Hidden, FromContainer(AutomationDraftReader::class)]
    public AutomationDraftReader $reader;

    #[Hidden, FromContainer(AutomationHistoryReader::class)]
    public AutomationHistoryReader $history;

    /**
     * The draft, read again as anybody changes it and as an agent starts or stops writing in it.
     */
    #[Computed]
    public LiveProp|AutomationDraftData $draft {
        get => DataResolver::liveReadWithLateEvents($this->readDraft(...), $this->draftEvents(...));
    }

    /**
     * The times the draft was tried, the newest first; none before Run now was pressed.
     *
     * @var LiveProp|list<AutomationRunItemData>
     */
    #[Computed]
    public LiveProp|array $draftRuns {
        get => DataResolver::liveReadWithLateEvents($this->readRuns(...), $this->runEvents(...));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function component(): string
    {
        return 'automation/Draft';
    }

    /**
     * The name of the draft, for the browser's tab.
     */
    #[Override]
    public function title(): string
    {
        $draft = $this->request->record();

        return $this->reader->shownName($draft->definition());
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function stepsAbove(): array
    {
        return [BreadcrumbData::to(__('automation.page.title'), route('automations.index'))];
    }

    /**
     * The page has a header of its own, which holds the path.
     */
    #[Override]
    protected function showsTopBar(): bool
    {
        return false;
    }

    /**
     * Reads the draft for the viewer.
     */
    private function readDraft(): AutomationDraftData
    {
        return $this->reader->dataOf($this->request->record());
    }

    /**
     * Reads the runs of the automation the draft was tried with.
     *
     * @return list<AutomationRunItemData>
     */
    private function readRuns(): array
    {
        foreach ($this->request->record()->trial() as $trial) {
            return $this->history->historyOf($trial)->runs;
        }

        return [];
    }

    /**
     * The changes of this draft, and the turns in the chat it stands in, as an agent may write in it there.
     *
     * @return list<string>
     */
    private function draftEvents(): array
    {
        $draft = $this->request->record();

        return [
            ...$this->runEvents(),
            DataResolver::broadcastNameAt(AutomationDraftsEvent::class, RecordReference::of($draft)),
            DataResolver::broadcastNameAt(DriverRunShownEvent::class, $draft->homeReference()),
        ];
    }

    /**
     * What starts, ends or changes a run of this draft: the draft itself, and the automation it was tried with.
     *
     * @return list<string>
     */
    private function runEvents(): array
    {
        $draft = $this->request->record();

        $trials = array_map(
            static fn (string $id): RecordReference => RecordReference::to(Automation::class, $id),
            iterator_to_array($draft->automation_id, false),
        );

        return [
            ...DataResolver::broadcastNamesAt([AutomationEvent::class], $trials),
            DataResolver::broadcastNameAt(AutomationDraftEvent::class, RecordReference::of($draft)),
        ];
    }
}
