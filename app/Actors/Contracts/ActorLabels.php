<?php

declare(strict_types=1);

namespace App\Actors\Contracts;

use App\Actors\ActorReference;
use App\Support\ActorNames;

/**
 * The display names of any actors, read with one query per actor type, through the provider each type's owner
 * registered; it never asks what type an actor is.
 */
interface ActorLabels
{
    /**
     * @param  list<ActorReference>  $actors
     */
    public function labelsFor(array $actors): ActorNames;
}
