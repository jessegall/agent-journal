<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Support;

/**
 * A refactor tool that works on the extension its own arguments name, such as the one to rename.
 */
interface NamesItsPackage
{
    /**
     * The Composer name of the extension among the run's arguments after the tool's name.
     *
     * @param  list<string>  $arguments
     */
    public static function packageNamedIn(array $arguments): string;
}
