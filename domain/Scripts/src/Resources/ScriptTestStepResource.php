<?php

declare(strict_types=1);

namespace Domain\Scripts\Resources;

use App\Deprecated\Models\Support\Attributes\RelatedResourceOf;
use App\Deprecated\Models\Support\RelatedResource;
use Domain\Scripts\Data\ScriptTestResult;
use Domain\Scripts\Models\ScriptTestRun;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * @deprecated
 */
#[TypeScript]
final class ScriptTestStepResource extends Resource
{
    /**
     * @param  RelatedResource<ScriptTestRunResource>  $run
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Ulid]
        public readonly string $runId,
        public readonly int $ordinal,
        public readonly ScriptTestResult $result,
        #[RelatedResourceOf(ScriptTestRun::class)]
        public readonly RelatedResource $run = new RelatedResource(),
    ) {}
}
