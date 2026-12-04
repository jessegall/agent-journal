<?php

declare(strict_types=1);

namespace App\Scripts\Resources;

use App\Scripts\Data\ScriptScenario;
use App\Scripts\Data\ScriptTestResult;
use App\Scripts\Models\ScriptTestRun;
use App\Scripts\Models\ScriptTestStep;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
final class ScriptTestRunResource extends Resource
{
    /** @param list<ScriptTestResult> $results */
    public function __construct(
        public readonly string $id,
        public readonly int $workingVersion,
        public readonly int $stepCount,
        public readonly string $source,
        public readonly string $author,
        public readonly bool $isCancelled,
        public readonly ScriptScenario $scenario,
        public readonly string $cancelAddress,
        #[DataCollectionOf(ScriptTestResult::class)]
        public readonly array $results,
    ) {}

    public static function fromScriptTestRun(ScriptTestRun $run): self
    {
        $stepCount = count($run->scenario->steps);
        $cancelAddress = route('scripts.cancel-test', ['profile' => $run->profile_key, 'run' => $run->id], false);
        $results = array_values($run->steps->map(fn (ScriptTestStep $step) => $step->result)->all());

        return new self(
            $run->id,
            $run->working_version,
            $stepCount,
            $run->script_source->text,
            $run->author_id,
            $run->cancelled,
            $run->scenario,
            $cancelAddress,
            $results,
        );
    }
}
