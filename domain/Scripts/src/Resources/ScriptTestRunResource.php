<?php

declare(strict_types=1);

namespace Domain\Scripts\Resources;

use App\Deprecated\Models\Support\Attributes\RelatedResourceOf;
use App\Deprecated\Models\Support\RelatedResource;
use Domain\Scripts\Data\CompiledScript;
use Domain\Scripts\Data\ScriptScenario;
use Domain\Scripts\Data\ScriptSource;
use Domain\Scripts\Data\ScriptTestResult;
use Domain\Scripts\Models\ScriptEditorBinding;
use Illuminate\Support\Collection;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A test run of a script as it is sent out: what it played, by whom, and its steps when they were loaded.
 *
 * @deprecated
 */
#[TypeScript]
final class ScriptTestRunResource extends Resource
{
    /**
     * @param  RelatedResource<ScriptEditorBindingResource>  $authorEditorBinding
     * @param  Collection<int, ScriptTestStepResource>  $steps
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly string $sourceKey,
        public readonly int $workingVersion,
        public readonly ScriptSource $scriptSource,
        #[Hidden]
        public readonly CompiledScript $compiled,
        public readonly ScriptScenario $scenario,
        public readonly string $authorId,
        #[MapInputName('cancelled')]
        public readonly bool $isCancelled,
        #[RelatedResourceOf(ScriptEditorBinding::class)]
        public readonly RelatedResource $authorEditorBinding = new RelatedResource(),
        #[DataCollectionOf(ScriptTestStepResource::class)]
        public readonly Collection $steps = new Collection(),
    ) {}

    /**
     * What each loaded step of the run came to, in their order.
     *
     * @return list<ScriptTestResult>
     */
    public function results(): array
    {
        return array_values($this->steps->map(static fn (ScriptTestStepResource $step) => $step->result)->all());
    }
}
