<?php

declare(strict_types=1);

namespace Domain\Profiles\Dtos;

use Domain\Scripts\Data\ScriptScenario;
use Spatie\LaravelData\Attributes\Validation\Min;
use Spatie\LaravelData\Dto;

/**
 * @deprecated
 */
final class RunScriptTestInput extends Dto
{
    public function __construct(#[Min(0)]
        public readonly int $workingVersion, public readonly ScriptScenario $scenario) {}
}
