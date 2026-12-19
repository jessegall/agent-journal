<?php

declare(strict_types=1);

namespace Domain\Scripts\Contracts;

use App\Engine\Domains\Contracts\Domain;

/**
 * A word of the script language with a full name: Journal, the domain it is about, its section and its key, such as
 * Journal.Actors.Scope.Agent.
 */
interface ScriptName
{
    /**
     * The last part of its name, such as Agent.
     */
    public static function key(): string;

    /**
     * The domain it is about, whose name stands in the full name.
     *
     * @return class-string<Domain>
     */
    public static function domain(): string;
}
