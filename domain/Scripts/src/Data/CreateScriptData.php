<?php

declare(strict_types=1);

namespace Domain\Scripts\Data;

use App\Engine\Data\Attributes\Trimmed;
use App\Engine\Data\JournalData;
use Domain\Scripts\Attributes\ReadableScript;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Present;

/**
 * What a new script is made with.
 */
final class CreateScriptData extends JournalData
{
    public function __construct(
        #[Trimmed]
        #[Max(120)]
        public readonly string $name,
        #[Present, Max(20000), ReadableScript]
        public readonly string $source,
    ) {}
}
