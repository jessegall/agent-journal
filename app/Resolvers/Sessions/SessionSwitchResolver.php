<?php

declare(strict_types=1);

namespace App\Resolvers\Sessions;

use App\Agents\Models\AgentSession;
use App\Resolvers\Contracts\SubjectResolver;
use App\Resolvers\Sessions\Generated\SessionSwitchResolverMakers;
use App\Sessions\Models\SessionSwitch;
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
 * The SessionSwitch records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones are in SessionSwitchResolverMakers, which make:resolver rewrites.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T>
 *
 * @implements SubjectResolver<SessionSwitch>
 *
 * @method static SessionSwitchResolver<SessionSwitch> & RecordResolver<SessionSwitch> oneById(string $id)
 * @method static SessionSwitchResolver<Option<SessionSwitch>> & OptionResolver<SessionSwitch> optionalById(string $id)
 * @method static SessionSwitchResolver<Collection<int, SessionSwitch>> & CollectionResolver<SessionSwitch> manyById(string ...$ids)
 * @method static SessionSwitchResolver<LengthAwarePaginator<int, SessionSwitch>> & PaginatorResolver<SessionSwitch> pageById(RecordPage $page, string ...$ids)
 * @method static ScopedRecordSelection<SessionSwitch, SessionSwitchResolver<SessionSwitch> & RecordResolver<SessionSwitch>, SessionSwitchResolver<Option<SessionSwitch>> & OptionResolver<SessionSwitch>, SessionSwitchResolver<Collection<int, SessionSwitch>> & CollectionResolver<SessionSwitch>, SessionSwitchResolver<LengthAwarePaginator<int, SessionSwitch>> & PaginatorResolver<SessionSwitch>> for(AgentSession $session)
 */
class SessionSwitchResolver extends ModelResolver implements SubjectResolver
{
    /**
     * @use SessionSwitchResolverMakers<T>
     */
    use SessionSwitchResolverMakers;

    /**
     * The SessionSwitch records named for.
     *
     * @return ScopedRecordSelection<SessionSwitch, SessionSwitchResolver<SessionSwitch> & RecordResolver<SessionSwitch>, SessionSwitchResolver<Option<SessionSwitch>> & OptionResolver<SessionSwitch>, SessionSwitchResolver<Collection<int, SessionSwitch>> & CollectionResolver<SessionSwitch>, SessionSwitchResolver<LengthAwarePaginator<int, SessionSwitch>> & PaginatorResolver<SessionSwitch>>
     */
    protected static function scopeFor(AgentSession $session): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->ofSession($session->id));
    }
}
