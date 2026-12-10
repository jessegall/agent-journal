<?php

declare(strict_types=1);

namespace Domain\Problems\Http\Resolvers;

use App\Actors\ActorReference;
use App\Support\Resolver\AbstractResolver;
use App\Support\Resolver\Attributes\Optional;
use App\Support\Resolver\Attributes\Paged;
use App\Support\Resolver\RecordPage;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\ResolverFactory;
use Domain\Problems\Dtos\Support\ProblemCountSelection;
use Domain\Problems\Models\Problem;
use Domain\Problems\Models\ProblemChange;
use Domain\Problems\Resolvers\ProblemChangeResolver;
use Domain\Problems\Resolvers\ProblemResolver;
use Illuminate\Pagination\LengthAwarePaginator;
use PhpOption\Option;

/**
 * The closed and ignored problem counts an owner's console shows, with the sequence of the newest change.
 *
 * @extends AbstractResolver<array{cleared: int, fixed: int, ignored: int, transitionSequence: int}>
 */
final class ProblemCountsResolver extends AbstractResolver
{
    /**
     * @param  ProblemResolver<LengthAwarePaginator<int, Problem>>  $cleared
     * @param  ProblemResolver<LengthAwarePaginator<int, Problem>>  $fixed
     * @param  ProblemResolver<LengthAwarePaginator<int, Problem>>  $ignored
     * @param  ProblemChangeResolver<Option<ProblemChange>>  $change
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Paged]
        private readonly ProblemResolver $cleared,

        #[Paged]
        private readonly ProblemResolver $fixed,

        #[Paged]
        private readonly ProblemResolver $ignored,

        #[Optional]
        private readonly ProblemChangeResolver $change,

        // ----------[ Dependencies ]----------

        private readonly ProblemCountSelection $page,

    ) {}

    /**
     * The resolver of the owner's counts.
     */
    public static function for(ActorReference $owner): self
    {
        $page = new RecordPage(1, 1);
        $selection = new ProblemCountSelection($owner, $page);
        $context = ResolverContext::of(['page' => $selection]);

        return ResolverFactory::build(self::class, $context, ['page' => $selection]);
    }

    /**
     * @return array{cleared: int, fixed: int, ignored: int, transitionSequence: int}
     */
    protected function resolveValue(): array
    {
        $newest = $this->change->newestSequenceFirst()->resolve();

        return [
            'cleared' => $this->cleared->closedAsCleared()->resolve()->total(),
            'fixed' => $this->fixed->closedAsFixed()->resolve()->total(),
            'ignored' => $this->ignored->ignoredBy($this->page->owner)->resolve()->total(),
            'transitionSequence' => $newest->map(static fn (ProblemChange $change) => $change->sequence)->getOrElse(0),
        ];
    }
}
