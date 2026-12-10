<?php

declare(strict_types=1);

namespace Domain\Plans\Data;

use Carbon\CarbonImmutable;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A phase's latest check receipt as its page shows it: what was checked, how it came out, when it was recorded, and
 * whether that was after the phase's tasks last changed.
 *
 * @deprecated
 */
#[TypeScript]
final class PhaseVerificationData extends Data
{
    public function __construct(
        public readonly string $operation,
        public readonly string $outcome,
        public readonly CarbonImmutable $recordedAt,
        public readonly bool $isAfterLastChange,
    ) {}
}
