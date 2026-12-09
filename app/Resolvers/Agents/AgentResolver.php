<?php

declare(strict_types=1);

namespace App\Resolvers\Agents;

use App\Agents\Models\Agent;
use App\Models\Support\JournalBuilder;
use App\Resolvers\Agents\Concerns\AgentResolverIdeSupport;
use App\Resolvers\Agents\Scopes\AgentResolverScopes;
use App\Support\IdList;
use App\Support\IdListPage;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\ScopedRecordSelection;

/**
 * The Agent records a caller may read: every method reads within them.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, Agent>
 */
class AgentResolver extends ModelResolver
{
    use AgentResolverIdeSupport;
    use AgentResolverScopes;

    /**
     * The names of these agents, by agent id.
     *
     * @param  string|list<string>  ...$ids
     * @return AgentResolver<array<string, string>>
     */
    public static function namesById(array|string ...$ids): self
    {
        $flatIds = IdList::flatten($ids);

        return self::reading(static fn (JournalBuilder $query) => self::readNamesById($query, $flatIds));
    }

    /**
     * @param  JournalBuilder<Agent>  $query
     * @param  string|list<string>  ...$ids
     * @return array<string, string>
     */
    private static function readNamesById(JournalBuilder $query, array|string ...$ids): array
    {
        $flatIds = IdList::flatten($ids);

        return $query->whereKey($flatIds)->pluck('name', 'id')->all();
    }

    /**
     * These agents, oldest first.
     *
     * @param  string|list<string>  ...$ids
     * @return ScopedRecordSelection<Agent>
     */
    public static function oldestFirstAmong(array|string ...$ids): ScopedRecordSelection
    {
        $flatIds = IdList::flatten($ids);

        return self::withScope(static fn (JournalBuilder $query) => $query->whereKey($flatIds)->oldestFirst());
    }

    /**
     * The agents not retired on this id page, oldest first.
     *
     * @return ScopedRecordSelection<Agent>
     */
    public static function unretiredOnPage(IdListPage $page): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query
            ->unretired()
            ->oldestFirst()
            ->onIdPage($page));
    }

    /**
     * The agent when it is not retired.
     *
     * @return ScopedRecordSelection<Agent>
     */
    public static function unretiredWithId(string $id): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->whereKey($id)->unretired());
    }
}
