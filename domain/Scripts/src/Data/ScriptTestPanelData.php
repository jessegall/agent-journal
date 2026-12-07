<?php

declare(strict_types=1);

namespace Domain\Scripts\Data;

use Domain\Scripts\Resources\ScriptTestRunResource;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
final class ScriptTestPanelData extends Data
{
    /**
     * @param  array<string, list<string>>  $recordings
     * @param  list<ScriptTestRunResource>  $runs
     * @param  array<string, array<string, string>>  $hookInputs
     */
    public function __construct(
        public readonly array $recordings,
        #[DataCollectionOf(ScriptTestRunResource::class)]
        public readonly array $runs,
        public readonly array $hookInputs = [],
    ) {}
}
