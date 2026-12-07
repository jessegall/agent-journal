<?php

declare(strict_types=1);

namespace Domain\Scripts\Resources;

use Domain\Scripts\Data\Flows\FlowGraphData;
use Domain\Scripts\Data\ScriptScenario;
use Domain\Scripts\Data\ScriptTestResult;
use Domain\Scripts\Models\ScriptTestRun;
use Domain\Scripts\Models\ScriptTestStep;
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
        public readonly string|null $cancelAddress,
        #[DataCollectionOf(ScriptTestResult::class)]
        public readonly array $results,
        public readonly FlowGraphData|null $flow = null,
    ) {}

    public static function forRun(ScriptTestRun $run, string|null $cancelAddress = null): self
    {
        $stepCount = count($run->scenario->steps);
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
