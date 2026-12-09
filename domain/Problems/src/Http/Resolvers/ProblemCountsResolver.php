<?php

declare(strict_types=1);

namespace Domain\Problems\Http\Resolvers;

use App\Actors\ActorReference;
use App\Support\Resolver\AbstractResolver;
use App\Support\Resolver\Attributes\Optional;
use App\Support\Resolver\Attributes\Paged;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\RecordPage;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\ResolverFactory;
use App\Support\Resolver\Scopes\PageScope;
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
     * @param  ProblemChangeResolver<Option<ProblemChange>>  $newestChange
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Paged, Scoped(ProblemResolver::CLOSED_AS_CLEARED, new PageScope('page'))]
        private readonly ProblemResolver $cleared,

        #[Paged, Scoped(ProblemResolver::CLOSED_AS_FIXED, new PageScope('page'))]
        private readonly ProblemResolver $fixed,

        #[Paged, Scoped(ProblemResolver::IGNORED_BY, 'owner', new PageScope('page'))]
        private readonly ProblemResolver $ignored,

        #[Optional, Scoped(ProblemChangeResolver::NEWEST_SEQUENCE_FIRST)]
        private readonly ProblemChangeResolver $newestChange,

    ) {}

    /**
     * The resolver of the owner's counts.
     */
    public static function for(ActorReference $owner): self
    {
        $page = new RecordPage(1, 1);
        $selection = new ProblemCountSelection($owner, $page);
        $context = ResolverContext::of(['page' => $selection]);

        return ResolverFactory::build(self::class, $context);
    }

    /**
     * @return array{cleared: int, fixed: int, ignored: int, transitionSequence: int}
     */
    protected function resolveValue(): array
    {
        $newest = $this->newestChange->resolve();

        return [
            'cleared' => $this->cleared->resolve()->total(),
            'fixed' => $this->fixed->resolve()->total(),
            'ignored' => $this->ignored->resolve()->total(),
            'transitionSequence' => $newest->map(static fn (ProblemChange $change) => $change->sequence)->getOrElse(0),
        ];
    }
}
