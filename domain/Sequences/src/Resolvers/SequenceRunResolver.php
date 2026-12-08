<?php

declare(strict_types=1);

namespace Domain\Sequences\Resolvers;

use App\Models\Support\JournalBuilder;
use App\Support\Resolver\ModelResolver;
use Domain\Sequences\Exceptions\SequenceRunMissing;
use Domain\Sequences\Models\SequenceRun;
use Domain\Sequences\Resolvers\Concerns\SequenceRunResolverIdeSupport;
use Domain\Sequences\Resolvers\Scopes\SequenceRunResolverScopes;
use Exception;

/**
 * The SequenceRun records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, SequenceRun>
 */
class SequenceRunResolver extends ModelResolver
{
    use SequenceRunResolverIdeSupport;
    use SequenceRunResolverScopes;

    /**
     * The run of this number among those the caller may read.
     *
     * @return SequenceRunResolver<SequenceRun>
     */
    public static function numbered(int $number): SequenceRunResolver
    {
        return self::reading(static fn (JournalBuilder $query) => $query->forActor()->numberedInJournal($number)
            ->firstOr(SequenceRunMissing::throwing()->forNumber($number)));
    }

    /**
     * The runs whoever follows them, for the journal's own work on a run.
     */
    public function acrossActors(): static
    {
        return $this->within(self::scopeAcrossActors());
    }

    protected static function missing(string $id): Exception
    {
        return SequenceRunMissing::forId($id);
    }
}
