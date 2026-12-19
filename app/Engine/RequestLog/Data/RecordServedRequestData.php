<?php

declare(strict_types=1);

namespace App\Engine\RequestLog\Data;

use App\Engine\Data\CommandData;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Min;

/**
 * A request the journal served: how it was made, what it answered and how long it took.
 */
final class RecordServedRequestData extends CommandData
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

    /**
     * The values, checked by their rules.
     */
    public static function new(string $method, string $path, int $status, int $durationMs): static
    {
        return self::validateAndCreate(get_defined_vars());
    }
}
