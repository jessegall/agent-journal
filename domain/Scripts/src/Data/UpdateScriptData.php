<?php

declare(strict_types=1);

namespace Domain\Scripts\Data;

use App\Engine\Data\JournalData;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Optional;

/**
 * The changes to a script; a field left out is not changed.
 */
final class UpdateScriptData extends JournalData
{
    public function __construct(
        #[Max(120)]
        public readonly string|Optional $name = new Optional(),
        #[Max(20000)]
        public readonly string|Optional $source = new Optional(),
        #[Max(20000)]
        public readonly string|Optional $workingCopy = new Optional(),
    ) {}
}
