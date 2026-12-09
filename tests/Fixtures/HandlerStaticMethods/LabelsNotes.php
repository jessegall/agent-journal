<?php

declare(strict_types=1);

namespace Tests\Fixtures\HandlerStaticMethods;

/**
 * A trait a handler uses with instance methods only: nothing is found.
 */
trait LabelsNotes
{
    private function labelOf(Note $note): string
    {
        return $note->title;
    }
}
