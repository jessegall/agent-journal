<?php

declare(strict_types=1);

namespace App\Deprecated\States\Contracts\Work;

use App\Deprecated\Actors\ActorReference;

/**
 * What the owner of an actor type answers for stack admission: the session stacks the acting actor's operation must
 * be admitted to before its transaction opens; an actor that works on no stack has none.
 *
 * @deprecated
 */
interface ActorStackSessionProvider
{
    /**
     * @return list<string> session ids
     */
    public function sessionsAllowedToStart(): array;

    /**
     * The sessions an actor runs now, so work addressed to it reaches its stacks; none for an actor with no stack.
     *
     * @return list<string> session ids
     */
    public function sessionsOf(ActorReference $actor): array;
}
