<?php

declare(strict_types=1);

namespace Domain\Projects\Data;

use App\Engine\Data\JournalData;
use Domain\Projects\Enums\TransferDirection;
use Spatie\LaravelData\Attributes\Validation\Filled;
use Spatie\LaravelData\Attributes\Validation\Max;

/**
 * Which way files should move and the file list the linked machine printed.
 */
final class CreateProjectTransferData extends JournalData
{
    public function __construct(
        public readonly TransferDirection $direction,
        #[Filled, Max(16777216)]
        public readonly string $machineList,
    ) {}
}
