<?php

declare(strict_types=1);

namespace App\Resolvers\Shell;

use App\Projects\Models\Project;
use App\Resolvers\Contracts\ResolvesRecords as ResolvesRecordsContract;
use App\Resolvers\Shell\Generated\RuleRevisionResolverMakers;
use App\Shell\Data\ShellRule;
use App\Shell\Models\RuleRevision;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\ModelResolver;

/**
 * The RuleRevision records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones are in RuleRevisionResolverMakers, which make:resolver rewrites.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T>
 *
 * @implements ResolvesRecordsContract<RuleRevision>
 */
class RuleRevisionResolver extends ModelResolver implements ResolvesRecordsContract
{
    /**
     * @use RuleRevisionResolverMakers<T>
     */
    use RuleRevisionResolverMakers;

    /**
     * The number the rule's next revision in the project takes.
     *
     * @return RuleRevisionResolver<int>
     */
    public static function nextRevisionOf(Project $project, ShellRule $rule): self
    {
        return new self(static fn (JournalBuilder $query) => self::readNextRevisionOf($query, $project, $rule));
    }

    /**
     * @param  JournalBuilder<RuleRevision>  $query
     */
    private static function readNextRevisionOf(JournalBuilder $query, Project $project, ShellRule $rule): int
    {
        return (int) $query->inProject($project->id)->ofRule($rule->scope, $rule->id)->max('revision') + 1;
    }
}
