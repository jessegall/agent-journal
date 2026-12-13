<?php

declare(strict_types=1);

namespace App\Engine\Scripting\Contracts;

use App\Engine\Bus\Command;

/**
 * A command a script may run with DISPATCH, as the actor the script runs for.
 */
interface ScriptCommand
{
    /**
     * The last part of its name, such as CreateMessage.
     */
    public static function key(): string;

    /**
     * The class of the values a script gives it; its properties give their names and types.
     *
     * @return class-string
     */
    public function values(): string;

    /**
     * The command of the journal the values make.
     */
    public function commandFor(object $values): Command;
}
