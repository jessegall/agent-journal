<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\DataBases;

use App\Engine\Data\JournalResource;

/**
 * A resource a model keeps in a column, so it is stored and read back and needs the Data base.
 */
final class StoredNote extends JournalResource
{
    public function __construct(public readonly string $text) {}
}
