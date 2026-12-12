<?php

declare(strict_types=1);

namespace App\Engine\Shell\Data;

use App\Engine\Data\JournalData;
use Spatie\LaravelData\Attributes\Validation\Max;

/**
 * What a background process is made with: what it is for and its command.
 */
final class CreateBackgroundProcessData extends JournalData
{
    public function __construct(
        #[Max(120)]
        public readonly string $name,
        #[Max(4000)]
        public readonly string $command,
    ) {}
}
