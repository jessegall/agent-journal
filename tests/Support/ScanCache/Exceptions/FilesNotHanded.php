<?php

declare(strict_types=1);

namespace Tests\Support\ScanCache\Exceptions;

use LogicException;

/**
 * A rule asked while it judged for files the architecture test did not hand it.
 */
final class FilesNotHanded extends LogicException
{
    /**
     * @param  class-string  $rule
     * @param  non-empty-list<string>  $files
     */
    public static function to(string $rule, array $files): self
    {
        $count = count($files);

        return new self(
            "{$rule} asked for {$count} files it was not handed, such as {$files[0]}; name their folder in alsoReads().",
        );
    }
}
