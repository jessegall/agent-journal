<?php

declare(strict_types=1);

namespace App\Deprecated\Sessions\Contracts;

use App\Agents\Models\AgentSession;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A record that belongs to one session, such as a turn or a switch: it is reached through its session and read inside
 * a session scope.
 *
 * @deprecated
 */
interface SessionRecord
{
    /**
     * The session the record belongs to.
     *
     * @return BelongsTo<AgentSession, *>
     */
    public function session(): BelongsTo;
}
