<?php

declare(strict_types=1);

namespace App\Engine\Instructions\Contracts;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Options\Option;

/**
 * A word between double braces in instructions, such as agent.name, and the value it stands for.
 */
interface InstructionPlaceholder
{
    /**
     * The word written between the braces.
     */
    public function key(): string;

    /**
     * What the word stands for, in a few words.
     */
    public function description(): string;

    /**
     * The value for the actor; none when the actor has none, which leaves the line out.
     *
     * @param  Actor  $actor
     * @return Option<string>
     */
    public function valueFor(Actor $actor): Option;
}
