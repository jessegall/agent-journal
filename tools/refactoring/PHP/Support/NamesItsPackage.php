<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Support;

use App\Engine\Options\Option;

/**
 * A refactor tool that works on the extension its own arguments name, such as the one to rename.
 */
interface NamesItsPackage
{
    /**
     * The Composer name of the extension among the run's arguments after the tool's name; none when they name none.
     *
     * @param  list<string>  $arguments
     * @return Option<string>
     */
    public static function packageNamedIn(array $arguments): Option;
}
