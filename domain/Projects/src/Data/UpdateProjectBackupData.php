<?php

declare(strict_types=1);

namespace Domain\Projects\Data;

use App\Engine\Data\JournalData;
use Spatie\LaravelData\Attributes\Validation\Filled;
use Spatie\LaravelData\Optional;

/**
 * How the test restore of a backup went: whether every file came back equal, and why not when it did not.
 */
final class UpdateProjectBackupData extends JournalData
{
    public function __construct(
        public readonly bool $isRestoreTested,
        #[Filled]
        public readonly string|Optional $restoreFault = new Optional(),
    ) {}
}
