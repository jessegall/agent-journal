<?php

declare(strict_types=1);

namespace App\Support\Resolver\Scopes\Subjects;

use App\Actors\ActorReference;
use App\Support\Eloquent\JournalBuilder;

/**
 * A subject resolver whose records belong to an actor, such as their owner, recipient or member: it keeps those of
 * one actor with the model's own predicate.
 */
interface ActorSubject
{
    /**
     * @param  JournalBuilder<*>  $query
     */
    public static function restrictToActor(JournalBuilder $query, ActorReference $actor): void;
}
