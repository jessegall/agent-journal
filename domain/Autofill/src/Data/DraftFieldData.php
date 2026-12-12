<?php

declare(strict_types=1);

namespace Domain\Autofill\Data;

use App\Engine\Data\JournalData;
use Spatie\LaravelData\Attributes\Validation\Max;

/**
 * One field of the dialog an agent drafts: its name and the label the user reads.
 */
final class DraftFieldData extends JournalData
{
    public function __construct(
        #[Max(64)]
        public readonly string $name,
        #[Max(120)]
        public readonly string $label,
    ) {}
}
