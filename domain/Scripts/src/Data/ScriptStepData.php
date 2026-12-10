<?php

declare(strict_types=1);

namespace Domain\Scripts\Data;

use App\Deprecated\States\Engine\Enums\StepStatus;
use Domain\Scripts\Models\ScriptStep;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One recorded step of a script run: how it ended, the port it left by and its bounded evidence.
 *
 * @deprecated
 */
#[TypeScript]
final class ScriptStepData extends Data
{
    public function __construct(
        #[MapInputName('stepReference')]
        public readonly string $step,
        public readonly StepStatus $status,
        public readonly string|null $port = null,
        public readonly string|null $evidence = null,
    ) {}

    /**
     * The recorded step as its Resource gives it.
     */
    public static function fromScriptStep(ScriptStep $result): self
    {
        return self::from($result->asResource());
    }
}
