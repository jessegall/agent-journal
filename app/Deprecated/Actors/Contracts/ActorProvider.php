<?php

declare(strict_types=1);

namespace App\Deprecated\Actors\Contracts;

use App\Deprecated\Access\Contracts\AuthoritySource;
use App\Deprecated\Actors\ActorReference;
use App\Deprecated\Actors\Exceptions\ActorUnavailable;
use PhpOption\Option;
use App\Deprecated\Actors\Contracts\Actor;

/**
 * Finds the actors of one type, registered with the actor registry by the owner of that type.
 *
 * @deprecated
 */
interface ActorProvider
{
    /**
     * @throws ActorUnavailable
     */
    public function actor(ActorReference $identity): Actor;

    /**
     * The authority the actor holds when another actor asks about it: none when it holds none now.
     *
     * @return Option<AuthoritySource>
     */
    public function authority(Actor $actor): Option;
}
