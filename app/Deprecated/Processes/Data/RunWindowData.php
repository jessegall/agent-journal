<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;
use App\Deprecated\Processes\Data\RunSnapshotData;

/**
 * One run as its page shows it: the snapshot the live updates keep current, each segment's escaped output tails and the
 * problems of its latest assessment.
 *
 * @deprecated
 */
#[TypeScript]
final class RunWindowData extends Data
{
    /**
     * @param  array<string, list<SegmentOutputData>>  $outputs  segment id => its streams
     * @param  array<string, list<ProblemData>>  $problems  segment id => the problems of its latest assessment
     */
    public function __construct(
        public readonly RunSnapshotData $snapshot,
        public readonly array $outputs,
        public readonly array $problems,
        public readonly string|null $stopReason = null,
    ) {}
}
