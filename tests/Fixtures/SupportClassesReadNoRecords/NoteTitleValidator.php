<?php

declare(strict_types=1);

namespace Tests\Fixtures\SupportClassesReadNoRecords;

use InvalidArgumentException;

/**
 * A validator handed a note, which the rule allows: it reads no record, only what it is given.
 */
final readonly class NoteTitleValidator
{
    public function validate(Note $note): void
    {
        if ($note->getAttribute('title') === '') {
            throw new InvalidArgumentException('A note needs a title.');
        }
    }
}
