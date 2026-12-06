<?php

declare(strict_types=1);

namespace App\Resolvers\Sessions;

use App\Agents\Models\AgentSession;
use App\Resolvers\Contracts\ResolvesRecords as ResolvesRecordsContract;
use App\Resolvers\Sessions\Generated\SessionSwitchResolverMakers;
use App\Sessions\Models\SessionSwitch;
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
 * The SessionSwitch records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones are in SessionSwitchResolverMakers, which make:resolver rewrites.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T>
 *
 * @implements ResolvesRecordsContract<SessionSwitch>
 *
 * @method static ScopedRecords<SessionSwitch, SessionSwitchResolver<SessionSwitch> & RecordResolver<SessionSwitch>, SessionSwitchResolver<Option<SessionSwitch>> & OptionResolver<SessionSwitch>, SessionSwitchResolver<Collection<int, SessionSwitch>> & CollectionResolver<SessionSwitch>, SessionSwitchResolver<LengthAwarePaginator<int, SessionSwitch>> & PaginatorResolver<SessionSwitch>> for(AgentSession $session)
 */
class SessionSwitchResolver extends ModelResolver implements ResolvesRecordsContract
{
    /**
     * @use SessionSwitchResolverMakers<T>
     */
    use SessionSwitchResolverMakers;

    /**
     * The SessionSwitch records named for.
     *
     * @return ScopedRecords<SessionSwitch, SessionSwitchResolver<SessionSwitch> & RecordResolver<SessionSwitch>, SessionSwitchResolver<Option<SessionSwitch>> & OptionResolver<SessionSwitch>, SessionSwitchResolver<Collection<int, SessionSwitch>> & CollectionResolver<SessionSwitch>, SessionSwitchResolver<LengthAwarePaginator<int, SessionSwitch>> & PaginatorResolver<SessionSwitch>>
     */
    protected static function scopeFor(AgentSession $session): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->ofSession($session->id));
    }
}
