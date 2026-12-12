<?php

declare(strict_types=1);

namespace Domain\Autofill\Data;

use App\Engine\Data\JournalData;

/**
 * One value the drafter gave a field of the dialog.
 */
final class DraftValueData extends JournalData
{
    public function __construct(
        public readonly string $name,
        public readonly string $value,
    ) {}
}
