<?php

declare(strict_types=1);

namespace App\Resolvers\Shell;

use App\Shell\Models\RuleProposalRevision;
use App\Shell\Models\ShellRequest;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;
use App\Support\Resolver\ScopedRecordSelection;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The RuleProposalRevision records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, RuleProposalRevision>
 *
 * @method RuleProposalRevisionResolver one(string $id)
 * @method RuleProposalRevisionResolver option(string $id)
 * @method RuleProposalRevisionResolver collection(string ...$ids)
 * @method RuleProposalRevisionResolver paginator(RecordPage $page, string ...$ids)
 * @method ScopedRecordSelection replying(ShellRequest $request, int $revision)
 */
class RuleProposalRevisionResolver extends ModelResolver
{
    /**
     * @return class-string<RuleProposalRevision>
     */
    public static function modelClass(): string
    {
        return RuleProposalRevision::class;
    }

    /**
     * The declaration revision that replies to the request's step at this revision.
     *
     * @return ScopedRecordSelection<RuleProposalRevision>
     */
    protected static function scopeReplying(ShellRequest $request, int $revision): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->replying($request, $revision));
    }
}
