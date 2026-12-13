<?php

declare(strict_types=1);

namespace App\Engine\Shell\Data;

use App\Engine\Data\JournalData;
use Spatie\LaravelData\Attributes\Validation\Present;
use Spatie\LaravelData\Optional;

/**
 * How a process ended: what it printed and the code it ended with, when its program reported one.
 */
final class FinishProcessData extends JournalData
{
    public function __construct(
        #[Present]
        public readonly string $output,
        public readonly int|Optional $exitCode = new Optional(),
    ) {}
}
