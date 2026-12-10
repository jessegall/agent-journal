<?php

declare(strict_types=1);

namespace Domain\Sequences\Http\View;

use Domain\Sequences\Data\SequenceStepData;
use Domain\Sequences\Models\Sequence;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One sequence read in full: its name, what it is about and its steps in order.
 *
 * @deprecated
 */
#[TypeScript]
final class SequenceDetail extends Data
{
    /**
     * @param  list<SequenceStepData>  $steps
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly string $name,
        public readonly string $summary,
        #[DataCollectionOf(SequenceStepData::class)]
        public readonly array $steps,
    ) {}

    public static function fromSequence(Sequence $sequence): self
    {
        $sequenceResource = $sequence->asResource();

        return new self(
            $sequenceResource->id,
            $sequenceResource->name,
            $sequenceResource->summary,
            $sequence->stepList(),
        );
    }
}
