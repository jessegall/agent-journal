<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\HandedReads;

use App\Engine\Options\Option;

/**
 * A note about the newest mark, a class of its own.
 */
final class Note
{
    /**
     * Creates the note.
     *
     * @param  Option<Mark>  $latest
     */
    public static function create(Option $latest): self
    {
        return new self();
    }
}
