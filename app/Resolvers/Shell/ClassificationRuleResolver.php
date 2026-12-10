<?php

declare(strict_types=1);

namespace App\Resolvers\Shell;

use App\Models\Support\JournalBuilder;
use App\Resolvers\Shell\Concerns\ClassificationRuleResolverIdeSupport;
use App\Resolvers\Shell\Scopes\ClassificationRuleResolverScopes;
use App\Shell\Models\ClassificationRule;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\ScopedRecordSelection;
use PhpOption\Option;
use Illuminate\Support\Collection;
use App\Support\Resolver\Enums\ReadLock;
use Carbon\CarbonImmutable;

/**
 * The ClassificationRule records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, ClassificationRule>
 *
 * Written by php tools/refactor resolver-methods:
 * @method static ClassificationRuleResolver<ClassificationRule> one(string $id)
 * @method static ClassificationRuleResolver<Option<ClassificationRule>> option(string $id)
 * @method static ClassificationRuleResolver<Collection<int, ClassificationRule>> collection(string|iterable ...$ids)
 * @method ClassificationRuleResolver<T> byId(string $id)
 * @method ClassificationRuleResolver<T> byIds(list<string> $ids)
 * @method ClassificationRuleResolver<T> locked(ReadLock $mode = ReadLock::Update)
 * @method ClassificationRuleResolver<T> ignoringMissing()
 * @method ClassificationRuleResolver<T> acrossProjects()
 * @method ClassificationRuleResolver<T> createdBefore(CarbonImmutable $moment)
 * @method ClassificationRuleResolver<T> createdAfter(CarbonImmutable $moment)
 * @method ClassificationRuleResolver<T> oldestFirst()
 * @method ClassificationRuleResolver<T> newestFirst()
 * @method ClassificationRuleResolver<T> updatedSince(CarbonImmutable $moment)
 * @method ClassificationRuleResolver<T> ofProject(string $projectId)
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
     * The active rules with their active revisions, at most this many.
     *
     * @return ScopedRecordSelection<ClassificationRule>
     */
    public static function activeWithRevision(int $limit): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query
            ->active()
            ->with('activeRevision')
            ->limit($limit));
    }
}
