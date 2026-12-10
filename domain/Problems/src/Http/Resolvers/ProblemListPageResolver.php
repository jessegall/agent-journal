<?php

declare(strict_types=1);

namespace Domain\Problems\Http\Resolvers;

use App\Actors\ActorReference;
use App\Support\Resolver\AbstractResolver;
use App\Support\Resolver\Attributes\Paged;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\ResolverFactory;
use App\Support\Resolver\Scopes\PageScope;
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
     * @param  ProblemResolver<LengthAwarePaginator<int, Problem>>  $shown
     * @param  ProblemResolver<LengthAwarePaginator<int, Problem>>  $shownOfSeverity
     * @param  ProblemResolver<LengthAwarePaginator<int, Problem>>  $hidden
     * @param  ProblemResolver<LengthAwarePaginator<int, Problem>>  $hiddenOfSeverity
     * @param  ProblemResolver<LengthAwarePaginator<int, Problem>>  $cleared
     * @param  ProblemResolver<LengthAwarePaginator<int, Problem>>  $fixed
     */
    public function __construct(

        private readonly ProblemListSelection $selection,

        // ----------[ Resolvers ]----------

        #[Paged, Scoped(
            ProblemResolver::ACTIVE,
            ProblemResolver::SHOWN_TO,
            ProblemResolver::SELECT_HANDOFF_MESSAGE,
            ProblemResolver::NEWEST_FIRST,
            new PageScope('page'),
        )]
        private readonly ProblemResolver $shown,

        #[Paged, Scoped(
            ProblemResolver::ACTIVE,
            ProblemResolver::SHOWN_TO,
            ProblemResolver::OF_SEVERITY,
            ProblemResolver::SELECT_HANDOFF_MESSAGE,
            ProblemResolver::NEWEST_FIRST,
            new PageScope('page'),
        )]
        private readonly ProblemResolver $shownOfSeverity,

        #[Paged, Scoped(
            ProblemResolver::ACTIVE,
            ProblemResolver::HIDDEN_FROM,
            ProblemResolver::SELECT_HANDOFF_MESSAGE,
            ProblemResolver::NEWEST_FIRST,
            new PageScope('page'),
        )]
        private readonly ProblemResolver $hidden,

        #[Paged, Scoped(
            ProblemResolver::ACTIVE,
            ProblemResolver::HIDDEN_FROM,
            ProblemResolver::OF_SEVERITY,
            ProblemResolver::SELECT_HANDOFF_MESSAGE,
            ProblemResolver::NEWEST_FIRST,
            new PageScope('page'),
        )]
        private readonly ProblemResolver $hiddenOfSeverity,

        #[Paged, Scoped(
            ProblemResolver::CLOSED_AS_CLEARED,
            ProblemResolver::SELECT_HANDOFF_MESSAGE,
            ProblemResolver::LATEST_CLOSED_FIRST,
            new PageScope('page'),
        )]
        private readonly ProblemResolver $cleared,

        #[Paged, Scoped(
            ProblemResolver::CLOSED_AS_FIXED,
            ProblemResolver::CLOSED_SINCE,
            ProblemResolver::SELECT_HANDOFF_MESSAGE,
            ProblemResolver::LATEST_CLOSED_FIRST,
            new PageScope('page'),
        )]
        private readonly ProblemResolver $fixed,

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
        return $this->listOf($this->selection->section)->resolve();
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
        $isOfSeverity = $this->selection->severity !== null;

        return match ($section) {
            ProblemSection::Open => $isOfSeverity ? $this->shownOfSeverity : $this->shown,
            ProblemSection::Ignored => $isOfSeverity ? $this->hiddenOfSeverity : $this->hidden,
            ProblemSection::Cleared => $this->cleared,
            ProblemSection::Fixed => $this->fixed,
        };
    }
}
