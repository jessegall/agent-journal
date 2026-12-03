<?php

declare(strict_types=1);

namespace App\Scripts\Resources;

use App\Scripts\Data\ScriptScenario;
use App\Scripts\Data\ScriptTestAnswer;
use App\Scripts\Models\ScriptTestRun;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
final class ScriptTestRunResource extends Resource
{
    /** @param list<ScriptTestAnswer> $answers */
    public function __construct(
        public readonly string $id,
        public readonly int $workingVersion,
        public readonly int $stepCount,
        public readonly string $source,
        public readonly string $author,
        public readonly bool $cancelled,
        public readonly ScriptScenario $scenario,
        public readonly string $cancelAddress,
        #[DataCollectionOf(ScriptTestAnswer::class)]
        public readonly array $answers,
    ) {}

    public static function fromScriptTestRun(ScriptTestRun $run): self
    {
        return new self(
            $run->id,
            $run->working_version,
            count($run->scenario->steps),
            $run->script_source->text,
            $run->author_id,
            $run->cancelled,
            $run->scenario,
            route('scripts.cancel-test', ['profile' => $run->profile_key, 'run' => $run->id], false),
            $run->steps->pluck('answer')->all(),
        );
    }
}
