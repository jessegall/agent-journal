<?php

declare(strict_types=1);

namespace Tests\Fixtures\Scopes;

use App\Access\Contracts\AuthoritySource;
use App\Actors\Contracts\Actor;
use App\Actors\Contracts\CurrentActorSetter;
use Closure;

/**
 * A sample the scope rule names: an actor set and cleared by hand; its own counter, changed and put back, is not.
 */
final class RestoresByHand
{
    private int $depth = 0;

    public function __construct(private readonly CurrentActorSetter $actors) {}

    public function run(Closure $work, Actor $actor, AuthoritySource $authority): mixed
    {
        $this->actors->set($actor, $authority);

        try {
            return $work();
        } finally {
            $this->actors->clear();
        }
    }

    public function counts(Closure $work): mixed
    {
        $before = $this->depth;
        $this->depth = $before + 1;

        try {
            return $work();
        } finally {
            $this->depth = $before;
        }
    }
}
