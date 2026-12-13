<?php

declare(strict_types=1);

namespace Domain\Scripts\Data;

use App\Engine\Data\JournalData;
use Domain\Scripts\Models\ScriptTestRun;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One test run in the editor's choice of runs.
 */
#[TypeScript]
final class ScriptTestRunOptionData extends JournalData
{
    public function __construct(
        #[Ulid]
        public readonly string $value,
        public readonly string $label,
    ) {}

    /**
     * The test run under its number.
     */
    public static function fromTestRun(ScriptTestRun $run): self
    {
        return new self($run->id, __('scripts.test_run_option.from_test_run.label', ['number' => $run->number]));
    }
}
