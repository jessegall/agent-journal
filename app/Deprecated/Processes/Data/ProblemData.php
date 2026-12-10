<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;
use App\Deprecated\Processes\Data\OutputProblem;

/**
 * One problem of a segment's output as a user reads it: stable code, stream and byte range, the reader revision, the
 * explanation and the next action.
 *
 * @deprecated
 */
#[TypeScript]
final class ProblemData extends Data
{
    public function __construct(
        public readonly string $code,
        public readonly string $stream,
        public readonly int $start,
        public readonly int $end,
        public readonly string $readerRevision,
        public readonly string $explanation,
        public readonly string $nextAction,
    ) {}

    public static function fromProblem(OutputProblem $problem): self
    {
        return new self(
            $problem->code->value,
            $problem->stream === null ? 'whole output' : $problem->stream->value,
            $problem->start,
            $problem->end,
            $problem->readerRevision,
            $problem->explanation,
            $problem->nextAction(),
        );
    }
}
