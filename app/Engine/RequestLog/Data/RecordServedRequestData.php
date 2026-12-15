<?php

declare(strict_types=1);

namespace App\Engine\RequestLog\Data;

use App\Engine\Data\JournalData;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Min;

/**
 * A request the journal served: how it was asked, what it answered and how long it took.
 */
final class RecordServedRequestData extends JournalData
{
    public function __construct(
        #[Max(8)]
        public readonly string $method,
        #[Max(512)]
        public readonly string $path,
        #[Min(100), Max(599)]
        public readonly int $status,
        #[Min(0)]
        public readonly int $durationMs,
    ) {}
}
