<?php

declare(strict_types=1);

namespace Domain\Autofill\Data;

use App\Engine\Data\JournalData;
use Spatie\LaravelData\Attributes\Validation\Present;

/**
 * One value the drafter gave a field of the dialog.
 */
final class DraftValueData extends JournalData
{
    public function __construct(
        public readonly string $name,
        #[Present]
        public readonly string $value,
    ) {}
}
