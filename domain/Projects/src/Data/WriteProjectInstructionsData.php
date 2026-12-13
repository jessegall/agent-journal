<?php

declare(strict_types=1);

namespace Domain\Projects\Data;

use App\Engine\Data\JournalData;
use Spatie\LaravelData\Attributes\Validation\Filled;
use Spatie\LaravelData\Attributes\Validation\Present;

/**
 * The new text of one instruction file of an agent's folder, with its path and the sha256 of the text that was read.
 */
final class WriteProjectInstructionsData extends JournalData
{
    public function __construct(
        #[Filled]
        public readonly string $path,
        #[Filled]
        public readonly string $seenHash,
        #[Present]
        public readonly string $text,
    ) {}
}
