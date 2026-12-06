<?php

declare(strict_types=1);

namespace App\Resolvers\Shell;

use App\Projects\Models\Project;
use App\Resolvers\Contracts\SubjectResolver;
use App\Resolvers\Shell\Generated\RuleRevisionResolverMakers;
use App\Shell\Data\ShellRule;
use App\Shell\Models\ClassificationRule;
use App\Shell\Models\RuleRevision;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\Contracts\CollectionResolver;
use App\Support\Resolver\Contracts\OptionResolver;
use App\Support\Resolver\Contracts\PaginatorResolver;
use App\Support\Resolver\Contracts\RecordResolver;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;
use App\Support\Resolver\ScopedRecordSelection;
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
 * @implements SubjectResolver<RuleRevision>
 *
 * @method static RuleRevisionResolver<RuleRevision> & RecordResolver<RuleRevision> oneById(string $id)
 * @method static RuleRevisionResolver<Option<RuleRevision>> & OptionResolver<RuleRevision> optionalById(string $id)
 * @method static RuleRevisionResolver<Collection<int, RuleRevision>> & CollectionResolver<RuleRevision> manyById(string ...$ids)
 * @method static RuleRevisionResolver<LengthAwarePaginator<int, RuleRevision>> & PaginatorResolver<RuleRevision> pageById(RecordPage $page, string ...$ids)
 * @method static RuleRevisionResolver<int> nextRevisionFor(Project $project, ShellRule $rule)
 * @method static ScopedRecordSelection<RuleRevision, RuleRevisionResolver<RuleRevision> & RecordResolver<RuleRevision>, RuleRevisionResolver<Option<RuleRevision>> & OptionResolver<RuleRevision>, RuleRevisionResolver<Collection<int, RuleRevision>> & CollectionResolver<RuleRevision>, RuleRevisionResolver<LengthAwarePaginator<int, RuleRevision>> & PaginatorResolver<RuleRevision>> forProposalRevision(string $revisionId)
 * @method static ScopedRecordSelection<RuleRevision, RuleRevisionResolver<RuleRevision> & RecordResolver<RuleRevision>, RuleRevisionResolver<Option<RuleRevision>> & OptionResolver<RuleRevision>, RuleRevisionResolver<Collection<int, RuleRevision>> & CollectionResolver<RuleRevision>, RuleRevisionResolver<LengthAwarePaginator<int, RuleRevision>> & PaginatorResolver<RuleRevision>> numberedForRule(ClassificationRule $rule, int $revision)
 */
class RuleRevisionResolver extends ModelResolver implements SubjectResolver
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
    protected static function scopeNextRevisionFor(Project $project, ShellRule $rule): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readNextRevisionFor($query, $project, $rule));
    }

    /**
     * @param  JournalBuilder<RuleRevision>  $query
     */
    private static function readNextRevisionFor(JournalBuilder $query, Project $project, ShellRule $rule): int
    {
        return (int) $query->inProject($project->id)->ofRule($rule->scope, $rule->id)->max('revision') + 1;
    }

    /**
     * The approved rule revision made from this declaration revision.
     *
     * @return ScopedRecordSelection<RuleRevision, RuleRevisionResolver<RuleRevision> & RecordResolver<RuleRevision>, RuleRevisionResolver<Option<RuleRevision>> & OptionResolver<RuleRevision>, RuleRevisionResolver<Collection<int, RuleRevision>> & CollectionResolver<RuleRevision>, RuleRevisionResolver<LengthAwarePaginator<int, RuleRevision>> & PaginatorResolver<RuleRevision>>
     */
    protected static function scopeForProposalRevision(string $revisionId): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->ofRuleProposalRevision($revisionId));
    }

    /**
     * The rule's approved revision with this number.
     *
     * @return ScopedRecordSelection<RuleRevision, RuleRevisionResolver<RuleRevision> & RecordResolver<RuleRevision>, RuleRevisionResolver<Option<RuleRevision>> & OptionResolver<RuleRevision>, RuleRevisionResolver<Collection<int, RuleRevision>> & CollectionResolver<RuleRevision>, RuleRevisionResolver<LengthAwarePaginator<int, RuleRevision>> & PaginatorResolver<RuleRevision>>
     */
    protected static function scopeNumberedForRule(ClassificationRule $rule, int $revision): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query
            ->inProject($rule->project_id)
            ->ofRule($rule->scope, $rule->rule_id)
            ->withRevision($revision));
    }
}
