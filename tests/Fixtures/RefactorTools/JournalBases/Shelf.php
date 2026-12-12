<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\JournalBases;

use App\Engine\Data\JournalData;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Dto;
use Spatie\LaravelData\Resource;

/**
 * A shelf's values on Spatie's base.
 */
final class ShelfData extends Data
{
    public function __construct(public readonly string $label) {}
}

/**
 * A shelf as it came in, on Spatie's base.
 */
final class ShelfInput extends Dto
{
    public function __construct(public readonly string $label) {}
}

/**
 * A shelf as a model stands for it, on Spatie's base.
 */
final class ShelfResource extends Resource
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
