<?php

declare(strict_types=1);

namespace App\Deprecated\Support\Resolver\Scopes;

use App\Deprecated\Models\Support\JournalBuilder;
use App\Deprecated\Support\Resolver\Contracts\Scope;
use App\Deprecated\Support\Resolver\ResolverContext;
use Closure;
use Illuminate\Database\Eloquent\Relations\Relation;

/**
 * Keeps every record and loads the named relationships with them, each under the lock its record is read under.
 *
 * @deprecated
 */
final readonly class LoadScope implements Scope
{
    /**
     * @param  list<string>  $relationships
     */
    public function __construct(private array $relationships) {}

    public function predicate(): string
    {
        return '';
    }

    public function restrict(JournalBuilder $query, ResolverContext $context): void
    {
        $query->with(array_fill_keys($this->relationships, self::lockingAs($query)));
    }

    /**
     * Locks a relationship's read as the query of its records locks, when it does.
     *
     * @param  JournalBuilder<*>  $query
     * @return Closure(Relation<*, *, *>): void
     */
    private static function lockingAs(JournalBuilder $query): Closure
    {
        return static function (Relation $relationship) use ($query): void {
            $related = $relationship->getQuery();

            foreach ($query->readLock() as $lock) {
                if (self::isJournalBuilder($related)) {
                    $related->locked($lock->ofRelated());
                }
            }
        };
    }

    /** @phpstan-assert-if-true JournalBuilder<*> $related */
    private static function isJournalBuilder(mixed $related): bool
    {
        return $related instanceof JournalBuilder;
    }
}
