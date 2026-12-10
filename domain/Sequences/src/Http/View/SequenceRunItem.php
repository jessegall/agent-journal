<?php

declare(strict_types=1);

namespace Domain\Sequences\Http\View;

use Domain\Sequences\Enums\SequenceRunStatus;
use Domain\Sequences\Models\SequenceRun;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One sequence run as a list or its reader shows it: its number and sequence, where it stands, its steps in order and
 * the step a running run is on.
 *
 * @deprecated
 */
#[TypeScript]
final class SequenceRunItem extends Data
{
    /**
     * @param  list<string>  $steps
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly int $number,
        public readonly string $name,
        public readonly SequenceRunStatus $status,
        public readonly int $currentStep,
        public readonly array $steps,
    ) {}

    /**
     * The run as its Resource gives it, with its steps in order.
     */
    public static function fromSequenceRun(SequenceRun $run): self
    {
        return self::from([...$run->asResource()->toArray(), 'steps' => $run->steps]);
    }
}
