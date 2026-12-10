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
use Domain\Problems\Enums\ProblemSeverity;
use Domain\Problems\Models\Problem;
use Domain\Problems\Models\ProblemChange;
use Domain\Problems\Resolvers\ProblemChangeResolver;
use Domain\Problems\Resolvers\ProblemResolver;
use Illuminate\Pagination\LengthAwarePaginator;
use PhpOption\Option;

/**
 * The open, closed and ignored problem counts an owner's console shows, with the sequence of the newest change.
 *
 * @extends AbstractResolver<array{errors: int, warnings: int, cleared: int, fixed: int, ignored: int, transitionSequence: int}>
 */
final class ProblemCountsResolver extends AbstractResolver
{
    /**
     * @param  ProblemResolver<LengthAwarePaginator<int, Problem>>  $errors
     * @param  ProblemResolver<LengthAwarePaginator<int, Problem>>  $warnings
     * @param  ProblemResolver<LengthAwarePaginator<int, Problem>>  $cleared
     * @param  ProblemResolver<LengthAwarePaginator<int, Problem>>  $fixed
     * @param  ProblemResolver<LengthAwarePaginator<int, Problem>>  $ignored
     * @param  ProblemChangeResolver<Option<ProblemChange>>  $change
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Paged, Scoped(
            ProblemResolver::ACTIVE,
            ProblemResolver::OPEN,
            ProblemResolver::SHOWN_TO,
            ProblemResolver::OF_SEVERITY,
            ProblemSeverity::Error,
            new PageScope('page'),
        )]
        private readonly ProblemResolver $errors,

        #[Paged, Scoped(
            ProblemResolver::ACTIVE,
            ProblemResolver::OPEN,
            ProblemResolver::SHOWN_TO,
            ProblemResolver::OF_SEVERITY,
            ProblemSeverity::Warning,
            new PageScope('page'),
        )]
        private readonly ProblemResolver $warnings,

        #[Paged, Scoped(ProblemResolver::CLOSED_AS_CLEARED, new PageScope('page'))]
        private readonly ProblemResolver $cleared,

        #[Paged, Scoped(ProblemResolver::CLOSED_AS_FIXED, new PageScope('page'))]
        private readonly ProblemResolver $fixed,

        #[Paged, Scoped(ProblemResolver::IGNORED_BY, 'owner', new PageScope('page'))]
        private readonly ProblemResolver $ignored,

        #[Optional, Scoped(ProblemChangeResolver::NEWEST_SEQUENCE_FIRST)]
        private readonly ProblemChangeResolver $change,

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
     * @return array{errors: int, warnings: int, cleared: int, fixed: int, ignored: int, transitionSequence: int}
     */
    protected function resolveValue(): array
    {
        $newest = $this->change->resolve();

        return [
            'errors' => $this->errors->resolve()->total(),
            'warnings' => $this->warnings->resolve()->total(),
            'cleared' => $this->cleared->resolve()->total(),
            'fixed' => $this->fixed->resolve()->total(),
            'ignored' => $this->ignored->resolve()->total(),
            'transitionSequence' => $newest->map(static fn (ProblemChange $change) => $change->sequence)->getOrElse(0),
        ];
    }
}
