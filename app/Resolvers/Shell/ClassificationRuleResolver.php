<?php

declare(strict_types=1);

namespace App\Resolvers\Shell;

use App\Projects\Models\Project;
use App\Shell\Data\ShellRule;
use App\Shell\Models\ClassificationRule;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\ScopedRecordSelection;

/**
 * The ClassificationRule records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, ClassificationRule>
 */
class ClassificationRuleResolver extends ModelResolver
{
    /**
     * @return class-string<ClassificationRule>
     */
    public static function modelClass(): string
    {
        return ClassificationRule::class;
    }

    /**
     * The rule's classification in the project; none before its first.
     *
     * @return ScopedRecordSelection<ClassificationRule>
     */
    public static function forRule(Project $project, ShellRule $rule): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query
            ->inProject($project->id)
            ->ofRule($rule->scope, $rule->id));
    }

    /**
     * The active rules with their active revisions, at most this many.
     *
     * @return ScopedRecordSelection<ClassificationRule>
     */
    public static function activeWithRevision(int $limit): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query
            ->active()
            ->withActiveRevision()
            ->limit($limit));
    }
}
