<?php

declare(strict_types=1);

namespace Tests\Architecture\Engine\Exceptions;

use RuntimeException;

/**
 * A run names changed files and none of them exists, so its rules would judge nothing and pass.
 */
final class ChangedFilesMissing extends RuntimeException
{
    /**
     * @param  list<string>  $names
     */
    public static function named(array $names): self
    {
        return new self('None of the named files exists, so no rule judges anything: '.implode(', ', $names).'.');
    }
}
