<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Support;

/**
 * A refactor tool built from the run's arguments, such as the classes to move. The runner reads a --list=<file> and
 * hands its lines over, so the tool itself reads no file.
 */
interface ArgumentReceiver
{
    /**
     * @param  list<string>  $arguments  the run's arguments after the tool's name, with each --list file's lines
     * @return static
     */
    public static function fromArguments(array $arguments): static;
}
