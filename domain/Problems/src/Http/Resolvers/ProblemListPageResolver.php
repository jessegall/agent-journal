<?php

declare(strict_types=1);

namespace Domain\Problems\Http\Resolvers;

use App\Actors\ActorReference;
use App\Support\Resolver\AbstractResolver;
use App\Support\Resolver\Attributes\Paged;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\ResolverFactory;
use Domain\Problems\Dtos\ProblemHistoryView;
use Domain\Problems\Dtos\ProblemView;
use Domain\Problems\Dtos\Support\ProblemListSelection;
use Domain\Problems\Enums\ProblemSection;
use Domain\Problems\Models\Problem;
use Domain\Problems\Resolvers\ProblemResolver;
use Illuminate\Pagination\LengthAwarePaginator;

/**
 * One page of a console list: Open or Ignored, newest first and of one severity when one is chosen, or a closed
 * group, latest closed first.
 *
 * @extends AbstractResolver<LengthAwarePaginator<int, Problem>>
 */
final class ProblemListPageResolver extends AbstractResolver
{
    /**
     * @param  ProblemResolver<LengthAwarePaginator<int, Problem>>  $problems
     */
    public function __construct(

        private readonly ProblemListSelection $selection,

        // ----------[ Resolvers ]----------

        #[Paged]
        private readonly ProblemResolver $problems,

    ) {}

    /**
     * The resolver of a page of the Open list or of the problems the owner hid.
     */
    public static function ofConsole(ActorReference $owner, ProblemView $view): self
    {
        return self::of(ProblemListSelection::ofConsole($owner, $view));
    }

    /**
     * The resolver of a page of a collapsed group.
     */
    public static function ofHistory(ActorReference $owner, ProblemHistoryView $view): self
    {
        return self::of(ProblemListSelection::ofHistory($owner, $view));
    }

    /**
     * @return LengthAwarePaginator<int, Problem>
     */
    protected function resolveValue(): LengthAwarePaginator
    {
        $list = $this->listOf($this->selection->section);

        return $list->onPage($this->selection->page)->selectHandoffMessage()->resolve();
    }

    private static function of(ProblemListSelection $selection): self
    {
        $context = ResolverContext::of(['page' => $selection]);

        return ResolverFactory::build(self::class, $context, ['selection' => $selection]);
    }

    /**
     * @return ProblemResolver<LengthAwarePaginator<int, Problem>>
     */
    private function listOf(ProblemSection $section): ProblemResolver
    {
        $owner = $this->selection->owner;

        return match ($section) {
            ProblemSection::Open => $this->ofChosenSeverity($this->problems->active()->shownTo($owner))->newestFirst(),
            ProblemSection::Ignored => $this->ofChosenSeverity($this->problems->active()->hiddenFrom($owner))
                ->newestFirst(),
            ProblemSection::Cleared => $this->problems->closedAsCleared()->latestClosedFirst(),
            ProblemSection::Fixed => $this->closedAtChosenTime($this->problems->closedAsFixed())->latestClosedFirst(),
        };
    }

    /**
     * @param  ProblemResolver<LengthAwarePaginator<int, Problem>>  $problems
     * @return ProblemResolver<LengthAwarePaginator<int, Problem>>
     */
    private function ofChosenSeverity(ProblemResolver $problems): ProblemResolver
    {
        $severity = $this->selection->severity;

        return $severity === null ? $problems : $problems->ofSeverity($severity);
    }

    /**
     * @param  ProblemResolver<LengthAwarePaginator<int, Problem>>  $problems
     * @return ProblemResolver<LengthAwarePaginator<int, Problem>>
     */
    private function closedAtChosenTime(ProblemResolver $problems): ProblemResolver
    {
        $time = $this->selection->time;

        return $time === null ? $problems : $problems->closedSince($time, $this->selection->isBefore);
    }
}
