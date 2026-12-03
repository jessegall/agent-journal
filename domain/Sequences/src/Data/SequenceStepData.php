<?php

declare(strict_types=1);

namespace Domain\Sequences\Data;

use App\Data\Validation\ExternalId;
use Domain\Sequences\Dtos\SequenceStep;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One step of a sequence definition as the editor holds it: its own id, which names it in an error, its title, when it
 * runs and when it is done.
 */
#[TypeScript]
final class SequenceStepData extends Data
{
    public function __construct(
        #[ExternalId('the sequence editor')]
        public readonly string $id,
        public readonly string $title,
        public readonly string $runsWhen,
        public readonly string $doneWhen,
    ) {}

    public static function fromSequenceStep(SequenceStep $step): self
    {
        return self::from([
            'id' => $step->id,
            'title' => $step->title,
            'runsWhen' => $step->runsWhen,
            'doneWhen' => $step->doneWhen,
        ]);
    }
}
