<?php

declare(strict_types=1);

namespace Tests\Fixtures\SingleImplementations\Contracts;

/**
 * Reads the notes kept.
 */
interface NoteReader
{
    public function read(): string;
}
