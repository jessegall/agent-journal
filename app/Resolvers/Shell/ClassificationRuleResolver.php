<?php

declare(strict_types=1);

namespace App\Resolvers\Shell;

use App\Projects\Models\Project;
use App\Resolvers\Contracts\TargetResolver;
use App\Resolvers\Shell\Generated\ClassificationRuleResolverMakers;
use App\Shell\Data\ShellRule;
use App\Shell\Models\ClassificationRule;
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
 * The ClassificationRule records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones are in ClassificationRuleResolverMakers, which make:resolver rewrites.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T>
 *
 * @implements TargetResolver<ClassificationRule>
 *
 * @method ClassificationRuleResolver oneById(string $id)
 * @method ClassificationRuleResolver optionalById(string $id)
 * @method ClassificationRuleResolver manyById(string ...$ids)
 * @method ClassificationRuleResolver pageById(RecordPage $page, string ...$ids)
 * @method ScopedRecordSelection forRule(Project $project, ShellRule $rule)
 * @method ScopedRecordSelection withProjectById(string $id)
 * @method ScopedRecordSelection activeWithRevision(int $limit)
 */
class ClassificationRuleResolver extends ModelResolver implements TargetResolver
{
    /**
     * @use ClassificationRuleResolverMakers<T>
     */
    use ClassificationRuleResolverMakers;

    /**
     * The rule's classification in the project; none before its first.
     *
     * @return ScopedRecordSelection<ClassificationRule, ClassificationRuleResolver<ClassificationRule> & RecordResolver<ClassificationRule>, ClassificationRuleResolver<Option<ClassificationRule>> & OptionResolver<ClassificationRule>, ClassificationRuleResolver<Collection<int, ClassificationRule>> & CollectionResolver<ClassificationRule>, ClassificationRuleResolver<LengthAwarePaginator<int, ClassificationRule>> & PaginatorResolver<ClassificationRule>>
     */
    protected static function scopeForRule(Project $project, ShellRule $rule): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query
            ->inProject($project->id)
            ->ofRule($rule->scope, $rule->id));
    }

    /**
     * The classification rule with this id, with its project.
     *
     * @return ScopedRecordSelection<ClassificationRule, ClassificationRuleResolver<ClassificationRule> & RecordResolver<ClassificationRule>, ClassificationRuleResolver<Option<ClassificationRule>> & OptionResolver<ClassificationRule>, ClassificationRuleResolver<Collection<int, ClassificationRule>> & CollectionResolver<ClassificationRule>, ClassificationRuleResolver<LengthAwarePaginator<int, ClassificationRule>> & PaginatorResolver<ClassificationRule>>
     */
    protected static function scopeWithProjectById(string $id): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->withProject()->whereKey($id));
    }

    /**
     * The active rules with their active revisions, at most this many.
     *
     * @return ScopedRecordSelection<ClassificationRule, ClassificationRuleResolver<ClassificationRule> & RecordResolver<ClassificationRule>, ClassificationRuleResolver<Option<ClassificationRule>> & OptionResolver<ClassificationRule>, ClassificationRuleResolver<Collection<int, ClassificationRule>> & CollectionResolver<ClassificationRule>, ClassificationRuleResolver<LengthAwarePaginator<int, ClassificationRule>> & PaginatorResolver<ClassificationRule>>
     */
    protected static function scopeActiveWithRevision(int $limit): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query
            ->active()
            ->withActiveRevision()
            ->limit($limit));
    }
}
