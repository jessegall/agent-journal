<?php

declare(strict_types=1);

namespace App\Engine\Scripting\Contracts;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Options\Option;
use App\Engine\States\Enums\HookType;

/**
 * Something a block of a script can wait for: an event that happened, or a hook called before something happens.
 */
interface ScriptTrigger
{
    /**
     * The last part of its name, such as MessageCreated.
     */
    public static function key(): string;

    /**
     * The event class, the command class or the type of hook it stands for.
     *
     * @return string|HookType
     */
    public function source(): string|HookType;

    /**
     * The types of actor it happens for, by the keys of their recipients, such as Agent.
     *
     * @return list<string>
     */
    public function recipients(): array;

    /**
     * The class of the values a script reads; its properties give their names and types.
     *
     * @return class-string
     */
    public function values(): string;

    /**
     * The values for this actor; none when the actor may not see it, and then nothing runs.
     *
     * @param  object  $occurrence
     * @param  Actor  $actor
     * @return Option<object>
     */
    public function valuesFor(object $occurrence, Actor $actor): Option;
}
