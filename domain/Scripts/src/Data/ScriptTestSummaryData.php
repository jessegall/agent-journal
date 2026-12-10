<?php

declare(strict_types=1);

namespace Domain\Scripts\Data;

use Domain\Scripts\Models\ScriptTestRun;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The newest test run of a script as the test badge shows it: which run it is and how many of its steps failed.
 *
 * @deprecated
 */
#[TypeScript]
final class ScriptTestSummaryData extends Data
{
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly int $failedSteps,
    ) {}

    /**
     * The summary of a run read with its failed step count.
     */
    public static function ofRun(ScriptTestRun $run): self
    {
        return self::from(['id' => $run->id, 'failedSteps' => $run->failed_steps_count]);
    }
}
