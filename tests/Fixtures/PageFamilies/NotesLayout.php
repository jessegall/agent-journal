<?php

declare(strict_types=1);

namespace Tests\Fixtures\PageFamilies;

use Override;

/**
 * The list of notes.
 */
abstract class NotesLayout extends ListLayout
{
    #[Override]
    final protected function query(): array
    {
        return ['notes'];
    }
}
