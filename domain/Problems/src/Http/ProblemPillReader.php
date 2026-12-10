<?php

declare(strict_types=1);

namespace Domain\Problems\Http;

use App\Actors\ActorReference;
use App\Actors\Contracts\CurrentActor;
use App\Http\Dtos\LiveListenerList;
use App\Http\Enums\PageData;
use App\Http\Pages\AppContext\Contracts\SharedPageDataProvider;
use App\Http\Responses\ScrolledList;
use Closure;
use Domain\Problems\Data\ProblemConsoleData;
use Domain\Problems\Data\ProblemHelpData;
use Domain\Problems\Data\ProblemSummaryData;
use Domain\Problems\Data\ProblemTransitionsData;
use Domain\Problems\Dtos\ProblemCursor;
use Domain\Problems\Dtos\ProblemHistoryView;
use Domain\Problems\Dtos\ProblemPicker;
use Domain\Problems\Dtos\ProblemView;
use Domain\Problems\Support\ProblemAccess;
use Domain\Problems\Support\ProblemHelp;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\OptionalProp;

/**
 * The owner's problems on every page: the pill's summary, read again when a problem changes, and the console, its
 * history, the help picker and the changes, read only when a partial reload asks; anyone else gets none.
 *
 * @deprecated
 */
final readonly class ProblemPillReader implements SharedPageDataProvider
{
    public function __construct(
        private Request $request,
        private CurrentActor $actors,
        private ProblemAccess $access,
        private ProblemConsoleRead $problems,
        private ProblemHelp $help,
    ) {}

    public function props(): array
    {
        if (! $this->access->isOwner()) {
            return [];
        }

        $owner = $this->actors->actor();
        $listeners = LiveListenerList::forData($owner->actorId(), PageData::Problems);

        return [
            'problemSummary' => Inertia::live(fn () => $this->summary($owner), $listeners->events, $listeners->channel),
            'problemConsole' => $this->selectedConsole(fn () => $this->console($owner), 'problemCursor'),
            'problemHistory' => $this->selectedConsole(fn () => $this->history($owner), 'historyCursor'),
            'problemTransitions' => Inertia::optional($this->transitions(...)),
            'problemHelp' => Inertia::optional(fn () => $this->helpPage($owner)),
        ];
    }

    /**
     * A console list as Inertia's infinite scroll, read only when asked: each further page is added below the items
     * shown, and its cursor travels under the cursor name.
     *
     * @param  Closure(): ProblemConsoleData  $read
     */
    private function selectedConsole(Closure $read, string $cursor): OptionalProp
    {
        $reader = new ProblemConsoleReader($read, $cursor, $this->request);

        return Inertia::optional(fn () => ScrolledList::selected($reader));
    }

    private function summary(ActorReference $owner): ProblemSummaryData
    {
        return $this->problems->summary($owner);
    }

    private function console(ActorReference $owner): ProblemConsoleData
    {
        return $this->problems->console($owner, ProblemView::fromRequest($this->request, $owner));
    }

    private function helpPage(ActorReference $owner): ProblemHelpData
    {
        return $this->help->page($owner, ProblemPicker::fromRequest($this->request, $owner));
    }

    private function history(ActorReference $owner): ProblemConsoleData
    {
        return $this->problems->history($owner, ProblemHistoryView::fromRequest($this->request, $owner));
    }

    private function transitions(): ProblemTransitionsData
    {
        return $this->problems->transitions(ProblemCursor::fromRequest($this->request));
    }
}
