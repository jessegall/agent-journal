<?php

declare(strict_types=1);

namespace App\Resolvers\Shell;

use App\Projects\Models\Project;
use App\Resolvers\Contracts\ResolvesRecords as ResolvesRecordsContract;
use App\Resolvers\Shell\Generated\RuleRevisionResolverMakers;
use App\Shell\Data\ShellRule;
use App\Shell\Models\ClassificationRule;
use App\Shell\Models\RuleRevision;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\CollectionResolver;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\OptionResolver;
use App\Support\Resolver\PaginatorResolver;
use App\Support\Resolver\RecordResolver;
use App\Support\Resolver\ScopedRecords;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The RuleRevision records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones are in RuleRevisionResolverMakers, which make:resolver rewrites.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T>
 *
 * @implements ResolvesRecordsContract<RuleRevision>
 *
 * @method static ScopedRecords<RuleRevision, RuleRevisionResolver<RuleRevision> & RecordResolver<RuleRevision>, RuleRevisionResolver<Option<RuleRevision>> & OptionResolver<RuleRevision>, RuleRevisionResolver<Collection<int, RuleRevision>> & CollectionResolver<RuleRevision>, RuleRevisionResolver<LengthAwarePaginator<int, RuleRevision>> & PaginatorResolver<RuleRevision>> ofProposalRevision(string $revisionId)
 * @method static ScopedRecords<RuleRevision, RuleRevisionResolver<RuleRevision> & RecordResolver<RuleRevision>, RuleRevisionResolver<Option<RuleRevision>> & OptionResolver<RuleRevision>, RuleRevisionResolver<Collection<int, RuleRevision>> & CollectionResolver<RuleRevision>, RuleRevisionResolver<LengthAwarePaginator<int, RuleRevision>> & PaginatorResolver<RuleRevision>> revisionOfRule(ClassificationRule $rule, int $revision)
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

    /**
     * The approved rule revision made from this declaration revision.
     *
     * @return ScopedRecords<RuleRevision, RuleRevisionResolver<RuleRevision> & RecordResolver<RuleRevision>, RuleRevisionResolver<Option<RuleRevision>> & OptionResolver<RuleRevision>, RuleRevisionResolver<Collection<int, RuleRevision>> & CollectionResolver<RuleRevision>, RuleRevisionResolver<LengthAwarePaginator<int, RuleRevision>> & PaginatorResolver<RuleRevision>>
     */
    protected static function scopeOfProposalRevision(string $revisionId): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->ofRuleProposalRevision($revisionId));
    }

    /**
     * The rule's approved revision with this number.
     *
     * @return ScopedRecords<RuleRevision, RuleRevisionResolver<RuleRevision> & RecordResolver<RuleRevision>, RuleRevisionResolver<Option<RuleRevision>> & OptionResolver<RuleRevision>, RuleRevisionResolver<Collection<int, RuleRevision>> & CollectionResolver<RuleRevision>, RuleRevisionResolver<LengthAwarePaginator<int, RuleRevision>> & PaginatorResolver<RuleRevision>>
     */
    protected static function scopeRevisionOfRule(ClassificationRule $rule, int $revision): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query
            ->inProject($rule->project_id)
            ->ofRule($rule->scope, $rule->rule_id)
            ->withRevision($revision));
    }
}
