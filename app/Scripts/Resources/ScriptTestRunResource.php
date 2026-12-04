<?php

declare(strict_types=1);

namespace App\Scripts\Resources;

use App\Profiles\Data\Flows\FlowGraphData;
use App\Scripts\Data\ScriptScenario;
use App\Scripts\Data\ScriptTestResult;
use App\Scripts\Models\ScriptTestRun;
use App\Scripts\Models\ScriptTestStep;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
final class ScriptTestRunResource extends Resource
{
    /**
     * @param  list<ScriptTestResult>  $results
     */
    public function __construct(
        #[Ulid]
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
        public readonly FlowGraphData|null $flow = null,
    ) {}

    public static function fromScriptTestRun(ScriptTestRun $run): self
    {
        $stepCount = count($run->scenario->steps);
        $cancelAddress = route('scripts.cancel-test', ['profile' => $run->profile_key, 'run' => $run->id], false);
        $flow = FlowGraphData::fromCompiled($run->compiled);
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
            $flow,
        );
    }
}
