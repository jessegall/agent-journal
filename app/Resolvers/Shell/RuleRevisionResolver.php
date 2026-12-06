<?php

declare(strict_types=1);

namespace App\Resolvers\Shell;

use App\Projects\Models\Project;
use App\Shell\Data\ShellRule;
use App\Shell\Models\ClassificationRule;
use App\Shell\Models\RuleRevision;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;
use App\Support\Resolver\ScopedRecordSelection;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The RuleRevision records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, RuleRevision>
 *
 * @method RuleRevisionResolver one(string $id)
 * @method RuleRevisionResolver option(string $id)
 * @method RuleRevisionResolver collection(string ...$ids)
 * @method RuleRevisionResolver paginator(RecordPage $page, string ...$ids)
 * @method RuleRevisionResolver nextRevisionFor(Project $project, ShellRule $rule)
 * @method ScopedRecordSelection forProposalRevision(string $revisionId)
 * @method ScopedRecordSelection numberedForRule(ClassificationRule $rule, int $revision)
 */
class RuleRevisionResolver extends ModelResolver
{
    /**
     * @return class-string<RuleRevision>
     */
    public static function modelClass(): string
    {
        return RuleRevision::class;
    }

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
     * @return ScopedRecordSelection<RuleRevision>
     */
    protected static function scopeForProposalRevision(string $revisionId): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->ofRuleProposalRevision($revisionId));
    }

    /**
     * The rule's approved revision with this number.
     *
     * @return ScopedRecordSelection<RuleRevision>
     */
    protected static function scopeNumberedForRule(ClassificationRule $rule, int $revision): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query
            ->inProject($rule->project_id)
            ->ofRule($rule->scope, $rule->rule_id)
            ->withRevision($revision));
    }
}
