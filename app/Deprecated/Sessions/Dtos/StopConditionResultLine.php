<?php

declare(strict_types=1);

namespace App\Deprecated\Sessions\Dtos;

use App\Deprecated\Sessions\Enums\StopConditionResultType;
use Spatie\LaravelData\Dto;

/**
 * One stop condition's result as an inspection shows it: its label, how it ended, how long it took and the safe
 * guidance it left; never its raw output.
 *
 * @deprecated
 */
final class StopConditionResultLine extends Dto
{
    public function __construct(
        public readonly string $label,
        public readonly StopConditionResultType $status,
        public readonly int|null $durationMilliseconds,
        public readonly int|null $exitCode,
        public readonly string|null $signal,
        public readonly bool $isTruncated,
        public readonly string $guidance,
    ) {}
}
