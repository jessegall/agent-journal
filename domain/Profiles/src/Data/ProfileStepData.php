<?php

declare(strict_types=1);

namespace Domain\Profiles\Data;

use App\States\Engine\Enums\StepStatus;
use Domain\Profiles\Models\ProfileStepResult;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One recorded step of a profile run: how it ended, the port it left by and its bounded evidence.
 */
#[TypeScript]
final class ProfileStepData extends Data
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
    public static function fromProfileStepResult(ProfileStepResult $result): self
    {
        return self::from($result->asResource());
    }
}
