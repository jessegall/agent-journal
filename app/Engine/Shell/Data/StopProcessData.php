<?php

declare(strict_types=1);

namespace App\Engine\Shell\Data;

use App\Engine\Data\JournalData;
use Spatie\LaravelData\Attributes\Validation\Present;

/**
 * What a process printed until it was stopped, which may be nothing.
 */
final class StopProcessData extends JournalData
{
    public function __construct(
        #[Present]
        public readonly string $output,
    ) {}
}
