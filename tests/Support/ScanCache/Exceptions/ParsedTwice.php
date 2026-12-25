<?php

declare(strict_types=1);

namespace Tests\Support\ScanCache\Exceptions;

use LogicException;

/**
 * A file whose tree this process already made was parsed again: every reader takes the tree the store holds.
 */
final class ParsedTwice extends LogicException
{
    public static function for(string $path): self
    {
        return new self("{$path} was parsed a second time in one process: the store of the facts let go of its tree.");
    }
}
