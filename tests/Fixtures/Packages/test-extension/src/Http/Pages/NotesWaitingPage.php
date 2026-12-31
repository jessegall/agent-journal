<?php

declare(strict_types=1);

namespace Domain\TestExtension\Http\Pages;

use App\Engine\Actors\CurrentActor;
use App\Engine\Records\RecordReference;
use App\Http\AppContext\BreadcrumbData;
use App\Http\Attributes\DataResolver;
use App\Http\Pages\PageObject;
use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\Route;
use App\Http\Screens\Contracts\Screen;
use Domain\Chat\Contracts\RecordCardReader;
use Domain\Chat\Data\RecordCardData;
use Domain\TestExtension\Http\Requests\NotesWaitingRequest;
use Inertia\LiveProp;
use Override;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Lazy;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;
use Spatie\TypeScriptTransformer\Attributes\TypeScriptType;

/**
 * The cards of two records that wait, each decided on in place; a record the viewer may not see has none.
 */
#[TypeScript]
#[PageRequest(NotesWaitingRequest::class)]
#[Route('/test-notes/waiting/{first}/{second}', 'test-notes.waiting')]
final class NotesWaitingPage extends PageObject implements Screen
{
    #[Hidden, FromContainer(RecordCardReader::class)]
    public RecordCardReader $cards;

    #[Hidden, FromContainer(CurrentActor::class)]
    public CurrentActor $viewer;

    #[Hidden, FromContainer(NotesWaitingRequest::class)]
    public NotesWaitingRequest $request;

    /**
     * The card of the first record, a value of its own so that deciding on it brings back this card alone.
     *
     * @var LiveProp|list<RecordCardData>
     */
    #[Computed, DataCollectionOf(RecordCardData::class)]
    #[TypeScriptType('list<'.RecordCardData::class.'>')]
    public LiveProp|array $firstCards {
        get => DataResolver::liveReadWithLateEvents($this->first(...), $this->firstEvents(...));
    }

    /**
     * The card of the second record.
     *
     * @var LiveProp|list<RecordCardData>
     */
    #[Computed, DataCollectionOf(RecordCardData::class)]
    #[TypeScriptType('list<'.RecordCardData::class.'>')]
    public LiveProp|array $secondCards {
        get => DataResolver::liveReadWithLateEvents($this->second(...), $this->secondEvents(...));
    }

    /**
     * The title, for the bar at the top and the tab of the browser.
     */
    #[Computed]
    public ClosureLazy|string $title {
        get => Lazy::closure(fn (): string => $this->title());
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function title(): string
    {
        return __('test_extension.waiting.title');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function component(): string
    {
        return 'test-notes/Waiting';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function stepsAbove(): array
    {
        return [BreadcrumbData::to(__('test_extension.title'), route('test-notes.index'))];
    }

    /**
     * The card of the first record.
     *
     * @return list<RecordCardData>
     */
    private function first(): array
    {
        return $this->cardOf($this->request->first());
    }

    /**
     * The card of the second record.
     *
     * @return list<RecordCardData>
     */
    private function second(): array
    {
        return $this->cardOf($this->request->second());
    }

    /**
     * The broadcasts after which the first card is read again.
     *
     * @return list<string>
     */
    private function firstEvents(): array
    {
        return $this->cards->eventsOf([$this->request->first()]);
    }

    /**
     * The broadcasts after which the second card is read again.
     *
     * @return list<string>
     */
    private function secondEvents(): array
    {
        return $this->cards->eventsOf([$this->request->second()]);
    }

    /**
     * The card of the record, when the viewer may see it.
     *
     * @param  RecordReference  $record
     * @return list<RecordCardData>
     */
    private function cardOf(RecordReference $record): array
    {
        return $this->cards->read([$record], $this->viewer->actor());
    }
}
