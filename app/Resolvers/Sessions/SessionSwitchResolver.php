<?php

declare(strict_types=1);

namespace App\Resolvers\Sessions;

use App\Agents\Models\AgentSession;
use App\Sessions\Models\SessionSwitch;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;
use App\Support\Resolver\ScopedRecordSelection;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The SessionSwitch records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, SessionSwitch>
 *
 * @method SessionSwitchResolver one(string $id)
 * @method SessionSwitchResolver option(string $id)
 * @method SessionSwitchResolver collection(string ...$ids)
 * @method SessionSwitchResolver paginator(RecordPage $page, string ...$ids)
 * @method ScopedRecordSelection for(AgentSession $session)
 */
class SessionSwitchResolver extends ModelResolver
{
    /**
     * @return class-string<SessionSwitch>
     */
    public static function modelClass(): string
    {
        return SessionSwitch::class;
    }

    /**
     * The SessionSwitch records named for.
     *
     * @return ScopedRecordSelection<SessionSwitch>
     */
    protected static function scopeFor(AgentSession $session): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->ofSession($session->id));
    }
}
