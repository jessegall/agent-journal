<?php

declare(strict_types=1);

namespace Domain\Sequences\Http\View;

use Domain\Sequences\Enums\SequenceRunStatus;
use Domain\Sequences\Models\SequenceRun;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One sequence run as a list or its reader shows it: its number and sequence, where it stands, its steps in order and
 * the step a running run is on.
 */
#[TypeScript]
final class SequenceRunRow extends Data
{
    /**
     * @param  list<string>  $steps
     */
    public function __construct(
        public readonly string $id,
        public readonly int $number,
        public readonly string $name,
        public readonly SequenceRunStatus $status,
        public readonly int $currentStep,
        public readonly array $steps,
    ) {}

    public static function fromRun(SequenceRun $run): self
    {
        return new self($run->id, $run->number, $run->name, $run->status, $run->current_step, array_values($run->steps));
    }
}
