<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\JournalBases;

use App\Engine\Data\JournalData;
use App\Engine\Data\JournalDto;
use App\Engine\Data\JournalResource;

/**
 * A shelf's values on Spatie's base.
 */
final class ShelfData extends JournalData
{
    public function __construct(public readonly string $label) {}
}

/**
 * A shelf as it came in, on Spatie's base.
 */
final class ShelfInput extends JournalDto
{
    public function __construct(public readonly string $label) {}
}

/**
 * A shelf as a model stands for it, on Spatie's base.
 */
final class ShelfResource extends JournalResource
{
    public function __construct(public readonly string $label) {}
}

/**
 * A shelf's values on the journal's base already.
 */
final class KeptShelfData extends JournalData
{
    public function __construct(public readonly string $label) {}
}
