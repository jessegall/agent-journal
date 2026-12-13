<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\GivenData;

use App\Engine\Data\JournalData;
use Spatie\LaravelData\Optional;

final class ShelfData extends JournalData
{
    public function __construct(
        public readonly string|Optional $title,
        public readonly string|Optional $note,
    ) {}
}
