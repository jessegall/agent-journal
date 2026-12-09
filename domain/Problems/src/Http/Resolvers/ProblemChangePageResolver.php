<?php

declare(strict_types=1);

namespace Domain\Problems\Http\Resolvers;

use App\Support\Resolver\AbstractResolver;
use App\Support\Resolver\Attributes\Optional;
use App\Support\Resolver\Attributes\Paged;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\RecordPage;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\ResolverFactory;
use App\Support\Resolver\Scopes\PageScope;
use Domain\Problems\Dtos\Support\ProblemChangePage;
use Domain\Problems\Dtos\Support\ProblemChangeSelection;
use Domain\Problems\Models\ProblemChange;
use Domain\Problems\Resolvers\ProblemChangeResolver;
use Illuminate\Pagination\LengthAwarePaginator;
use PhpOption\Option;

/**
 * The changes after a sequence, oldest first, with the sequence of the oldest change still kept.
 *
 * @extends AbstractResolver<ProblemChangePage>
 */
final class ProblemChangePageResolver extends AbstractResolver
{
    /**
     * @param  ProblemChangeResolver<LengthAwarePaginator<int, ProblemChange>>  $changes
     * @param  ProblemChangeResolver<Option<ProblemChange>>  $oldestKept
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Paged, Scoped(ProblemChangeResolver::AFTER_SEQUENCE, new PageScope('page'))]
        private readonly ProblemChangeResolver $changes,

        #[Optional, Scoped(ProblemChangeResolver::OLDEST_SEQUENCE_FIRST)]
        private readonly ProblemChangeResolver $oldestKept,

    ) {}

    /**
     * The resolver of at most this many changes after the sequence.
     */
    public static function after(int $sequence, int $limit): self
    {
        $page = new RecordPage(1, $limit);
        $selection = new ProblemChangeSelection($sequence, $page);
        $context = ResolverContext::of(['page' => $selection]);

        return ResolverFactory::build(self::class, $context);
    }

    protected function resolveValue(): ProblemChangePage
    {
        $changes = collect($this->changes->resolve()->items());
        $oldest = $this->oldestKept->resolve();
        $oldestSequence = $oldest->map(static fn (ProblemChange $change) => $change->sequence)->getOrElse(0);

        return new ProblemChangePage($changes, $oldestSequence);
    }
}
