<?php

declare(strict_types=1);

namespace Domain\Sequences\Http\View;

use Domain\Sequences\Models\Sequence;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One sequence in the list: its name, what it is about and how many steps it has.
 */
#[TypeScript]
final class SequenceRow extends Resource
{
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly string $name,
        public readonly string $summary,
        public readonly int $stepCount,
    ) {}

    public static function fromSequence(Sequence $sequence): self
    {
        return new self($sequence->id, $sequence->name, $sequence->summary, count($sequence->stepList()));
    }
}
