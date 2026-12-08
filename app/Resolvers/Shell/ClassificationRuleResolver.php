<?php

declare(strict_types=1);

namespace App\Resolvers\Shell;

use App\Models\Support\JournalBuilder;
use App\Projects\Models\Project;
use App\Resolvers\Shell\Scopes\ClassificationRuleResolverScopes;
use App\Shell\Data\ShellRule;
use App\Shell\Models\ClassificationRule;
use App\Support\Resolver\Delegates\CollectionResolver;
use App\Support\Resolver\Delegates\OneResolver;
use App\Support\Resolver\Delegates\OptionResolver;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\ScopedRecordSelection;
use Illuminate\Support\Collection;
use PhpOption\Option;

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
    use ClassificationRuleResolverScopes;

    /**
     * @return class-string<ClassificationRule>
     */
    public static function modelClass(): string
    {
        return ClassificationRule::class;
    }

    /**
     * The ClassificationRule of the id; a missing one is refused by name.
     *
     * @return ClassificationRuleResolver<ClassificationRule>
     */
    public static function one(string $id): self
    {
        return self::delegateTo(OneResolver::byId($id));
    }

    /**
     * The ClassificationRule of the id, or none.
     *
     * @return ClassificationRuleResolver<Option<ClassificationRule>>
     */
    public static function option(string $id): self
    {
        return self::delegateTo(OptionResolver::byId($id));
    }

    /**
     * Every ClassificationRule of the ids, in key order; a missing one is refused by name.
     *
     * @return ClassificationRuleResolver<Collection<int, ClassificationRule>>
     */
    public static function collection(string ...$ids): self
    {
        return self::delegateTo(CollectionResolver::byId(...$ids));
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
