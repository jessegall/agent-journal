<?php

declare(strict_types=1);

namespace App\Engine\Instructions\Contracts;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Options\Option;

/**
 * What a word between double braces in instructions stands for. Its PlaceholderKey gives the word, such as agent.name.
 */
interface InstructionPlaceholder
{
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
