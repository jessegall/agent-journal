<?php

declare(strict_types=1);

namespace Domain\Projects\Data;

use App\Engine\Data\JournalData;
use Spatie\LaravelData\Attributes\Validation\Min;

/**
 * The place a storage of a project points to.
 */
final class MoveProjectStorageData extends JournalData
{
    public function __construct(
        #[Min(1)]
        public readonly string $location,
    ) {}
}
