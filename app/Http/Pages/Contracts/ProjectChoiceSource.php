<?php

declare(strict_types=1);

namespace App\Http\Pages\Contracts;

use App\Engine\Actors\Contracts\Actor;
use App\Http\Data\CreationOptionData;

/**
 * The projects an actor can choose from, such as one for a new agent to work in.
 */
interface ProjectChoiceSource
{
    /**
     * The projects the actor can choose, each as an option.
     *
     * @return list<CreationOptionData>
     */
    public function choicesFor(Actor $actor): array;
}
