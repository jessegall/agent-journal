<?php

declare(strict_types=1);

namespace Domain\Problems\Http;

use App\Actors\ActorReference;
use App\Actors\Contracts\CurrentActor;
use App\Http\Dtos\LiveListeners;
use App\Http\Pages\AppContext\Contracts\ShellProps;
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
use Inertia\LiveProp;
use Inertia\OptionalProp;

/**
 * The owner's problems on every page: the pill's summary, read again on every page change, and the console, its
 * history, the help picker and the changes, read only when a partial reload asks; anyone else gets none.
 */
final readonly class ProblemShellProps implements ShellProps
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
        $listeners = LiveListeners::pageChanges($owner->actorId());

        return [
            'problemSummary' => new LiveProp(fn () => $this->summary($owner), $listeners->events, $listeners->channel),
            'problemConsole' => new OptionalProp(fn () => $this->console($owner)),
            'problemHelp' => new OptionalProp(fn () => $this->helpPage($owner)),
            'problemHistory' => new OptionalProp(fn () => $this->history($owner)),
            'problemTransitions' => new OptionalProp($this->transitions(...)),
        ];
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
