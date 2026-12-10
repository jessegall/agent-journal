<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Data;

use App\Deprecated\Shell\Models\EvidencePermit;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One owner-approved sample of the request: the exact line and effects approved, its capture limits, and, once run,
 * the run with each segment's own end and capture state. Samples are evidence only.
 *
 * @deprecated
 */
#[TypeScript]
final class SampleData extends Data
{
    /**
     * @param  list<string>  $approvedClasses
     * @param  list<string>  $segments  each segment's operation, end and capture state as one readable line
     */
    public function __construct(
        #[Ulid]
        public readonly string $permitId,
        public readonly string $line,
        public readonly array $approvedClasses,
        public readonly int $byteCap,
        public readonly int $secondsCap,
        #[Ulid]
        public readonly string $runId,
        public readonly array $segments,
    ) {}

    /**
     * @param  list<string>  $segments  each segment's operation, end and capture state as one readable line
     */
    public static function fromPermit(EvidencePermit $permit, array $segments): self
    {
        $permitResource = $permit->asResource();

        return new self(
            $permitResource->id,
            $permitResource->sourceLine,
            $permit->approved_classes,
            $permitResource->byteCap,
            $permitResource->secondsCap,
            (string) $permitResource->processRunId,
            $segments,
        );
    }
}
