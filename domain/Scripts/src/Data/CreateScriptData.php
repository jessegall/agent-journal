<?php

declare(strict_types=1);

namespace Domain\Scripts\Data;

use App\Engine\Data\JournalData;
use Spatie\LaravelData\Attributes\Validation\Max;

/**
 * What a new script is made with.
 */
final class CreateScriptData extends JournalData
{
    public function __construct(
        #[Max(120)]
        public readonly string $name,
        #[Max(20000)]
        public readonly string $source,
    ) {}
}
