<?php

declare(strict_types=1);

namespace Domain\Scripts\Data;

use App\Deprecated\Bus\Support\Validation\ValidationOnRead;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Min;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * @deprecated
 */
#[TypeScript]
#[ValidationOnRead]
final class ScriptScenario extends Data
{
    private const int STEP_LIMIT = 25;

    /**
     * @param  list<ScriptScenarioStep>  $steps
     */
    public function __construct(
        public readonly string $protocol,
        #[DataCollectionOf(ScriptScenarioStep::class), Min(1), Max(self::STEP_LIMIT)]
        public readonly array $steps,
        public readonly string|null $example = null,
    ) {}

    /**
     * @param  list<ScriptScenarioStep>  $steps
     */
    public function withSteps(array $steps): self
    {
        return new self($this->protocol, $steps, $this->example);
    }
}
