<?php

declare(strict_types=1);

namespace App\Engine\Scripting\Contracts;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Command;
use App\Engine\States\ContextLine;

/**
 * A type of actor a script runs for, such as an agent.
 */
interface ScriptRecipient
{
    /**
     * The key of the type, such as Agent.
     */
    public static function key(): string;

    /**
     * Whether the actor is of this type.
     */
    public function includes(Actor $actor): bool;

    /**
     * What gives an actor of this type the text a script sends it: a line it reads, or a command that delivers it.
     */
    public function send(ScriptRun $run, string $text): ContextLine|Command;
}
