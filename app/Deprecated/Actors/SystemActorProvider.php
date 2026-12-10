<?php

declare(strict_types=1);

namespace App\Deprecated\Actors;

use App\Deprecated\Actors\Contracts\Actor;
use App\Deprecated\Actors\Contracts\ActorProvider;
use App\Deprecated\Actors\Exceptions\ActorUnavailable;
use PhpOption\None;
use PhpOption\Option;
use App\Deprecated\Actors\ActorReference;
use App\Deprecated\Actors\SystemActor;

/**
 * The one system actor, the journal itself.
 *
 * @deprecated
 */
final readonly class SystemActorProvider implements ActorProvider
{
    public function actor(ActorReference $identity): Actor
    {
        if ($identity->isSameAs(ActorReference::system())) {
            return new SystemActor();
        }

        throw ActorUnavailable::forIdentity($identity);
    }

    /**
     * The journal holds rights only under a trusted entry it acts in, never when another actor asks about it.
     */
    public function authority(Actor $actor): Option
    {
        return None::create();
    }
}
