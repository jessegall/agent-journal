<?php

declare(strict_types=1);

namespace App\Agents\Dtos;

use App\States\Data\StackTarget;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Dto;

/**
 * One frame's settled tick: its stack, its frame id and the server time its settled invocation started, written to
 * the microsecond.
 *
 * @deprecated
 */
final class FrameSettlement extends Dto
{
    public const string TIME_FORMAT = 'Y-m-d\\TH:i:s.uP';

    public function __construct(
        public readonly StackTarget $target,
        #[Ulid]
        public readonly string $stackId,
        #[Ulid]
        public readonly string $frameId,
        public readonly string $settledAt,
    ) {}

    public static function at(StackTarget $target, string $stackId, string $frameId, CarbonImmutable $settledAt): self
    {
        return new self($target, $stackId, $frameId, $settledAt->format(self::TIME_FORMAT));
    }

    public function settledAt(): CarbonImmutable
    {
        return CarbonImmutable::parse($this->settledAt);
    }
}
