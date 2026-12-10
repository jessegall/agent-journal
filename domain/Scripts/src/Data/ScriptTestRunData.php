<?php

declare(strict_types=1);

namespace Domain\Scripts\Data;

use Domain\Scripts\Data\Flows\FlowGraphData;
use Domain\Scripts\Resources\ScriptTestRunResource;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One test run of a script as the test panel shows it: what it played, how far it got, its flowchart and the address
 * that cancels it.
 *
 * @deprecated
 */
#[TypeScript]
final class ScriptTestRunData extends Data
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
        public readonly FlowGraphData $flow,
    ) {}

    /**
     * The run as the panel shows it, from the run's resource with its steps loaded.
     */
    public static function ofRun(ScriptTestRunResource $run, string $cancelAddress): self
    {
        $stepCount = count($run->scenario->steps);
        $flow = FlowGraphData::fromCompiled($run->compiled);
        $results = $run->results();

        return new self(
            $run->id,
            $run->workingVersion,
            $stepCount,
            $run->scriptSource->text,
            $run->authorId,
            $run->isCancelled,
            $run->scenario,
            $cancelAddress,
            $results,
            $flow,
        );
    }
}
