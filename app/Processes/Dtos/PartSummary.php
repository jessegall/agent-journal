<?php

declare(strict_types=1);

namespace App\Processes\Dtos;

use App\Processes\Enums\CaptureStatus;
use App\Processes\Enums\LifecycleStatus;
use App\Processes\Enums\PartEndType;
use App\Processes\Run\PartResult;
use Spatie\LaravelData\Dto;

/**
 * One part of a run as its output summary shows it: where it is, how it ended, what it captured and its result.
 */
final class PartSummary extends Dto
{
    /**
     * @param  array<string, int>  $bytes
     */
    public function __construct(
        public readonly int $node,
        public readonly int $attempt,
        public readonly string $operation,
        public readonly LifecycleStatus $lifecycle,
        public readonly PartEndType $end,
        public readonly int|null $code,
        public readonly CaptureStatus $capture,
        public readonly array $bytes,
        public readonly PartResult $result,
    ) {}
}
