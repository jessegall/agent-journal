<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\ToolData;

use App\Engine\Data\JournalData;

/**
 * A note's title and body.
 */
final class CreateNoteData extends JournalData
{
    public function __construct(public readonly string $title, public readonly string $body) {}
}
