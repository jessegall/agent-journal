<?php

declare(strict_types=1);

namespace Tests\Fixtures\ChildConstructions\Models;

use Tests\Fixtures\ChildConstructions\Models\Concerns\Api\NotebookNoteApi;

/**
 * The parent that makes its notes through its generated API.
 */
final class Notebook
{
    use NotebookNoteApi;
}
