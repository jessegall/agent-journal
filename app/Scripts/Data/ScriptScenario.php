<?php

declare(strict_types=1);

namespace App\Scripts\Data;

use App\Profiles\Exceptions\ProfileDraftRefused;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
final class ScriptScenario extends Data
{
    private const int STEP_LIMIT = 25;

    /** @param list<ScriptScenarioStep> $steps */
    public function __construct(
        public readonly string $protocol,
        #[DataCollectionOf(ScriptScenarioStep::class)]
        public readonly array $steps,
    ) {
        if ($steps === [] || count($steps) > self::STEP_LIMIT) {
            throw ProfileDraftRefused::invalidScenario();
        }
    }
}
