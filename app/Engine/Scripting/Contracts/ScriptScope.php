<?php

declare(strict_types=1);

namespace App\Engine\Scripting\Contracts;

use App\Engine\Actors\Contracts\Actor;

/**
 * The actors a script or one of its blocks runs for, such as every agent.
 */
interface ScriptScope
{
    /**
     * The last part of its name, such as Agent.
     */
    public static function key(): string;

    /**
     * The types of actor it holds, by the keys of their recipients.
     *
     * @return list<string>
     */
    public function recipients(): array;

    /**
     * Whether the actor is in the scope of a script the writer wrote.
     */
    public function includes(Actor $actor, string $writerId): bool;
}
