<?php

declare(strict_types=1);

namespace Tests\Fixtures\HandedActor;

use App\Engine\Actors\Contracts\Actor;

final class Assignment
{
    /**
     * @param  Actor  $child
     * @param  Actor  $childActor
     */
    public static function give(Actor $child, Actor $childActor): void
    {
        self::record($child, $child->actorId());
    }

    private static function record(Actor $child, string $writerId): void
    {
        self::sendTo($child->actorId());
    }

    private static function sendTo(string $actorId): void {}

    private static function link(Actor $child, Actor $hostActor): void
    {
        self::record($child, $hostActor->actorId());
    }
}
