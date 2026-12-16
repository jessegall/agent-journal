<?php

declare(strict_types=1);

namespace Domain\Projects\Data;

use App\Engine\Data\JournalData;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Min;

/**
 * The folder of the machine a project connects.
 */
final class ConnectProjectFolderData extends JournalData
{
    public function __construct(
        #[Min(1), Max(1000)]
        public readonly string $folder,
    ) {}
}
