<?php

declare(strict_types=1);

namespace Domain\Scripts\Dtos;

use App\Deprecated\Access\Data\AccessPolicy;
use App\Deprecated\Access\Data\SessionAuthorization;
use App\Deprecated\States\Data\StackTarget;
use Domain\Scripts\Data\CompiledScript;
use Domain\Scripts\Data\ScriptScenarioStep;
use Spatie\LaravelData\Dto;

/**
 * What one step of a script test runs with: the scenario's protocol and step, the compiled script, the authority the
 * test runs under, the stack it rehearses on and the step's place.
 *
 * @deprecated
 */
final class ScriptTestStepInput extends Dto
{
    public function __construct(
        public readonly string $protocol,
        public readonly ScriptScenarioStep $step,
        public readonly CompiledScript $compiled,
        public readonly SessionAuthorization $authorization,
        public readonly AccessPolicy $access,
        public readonly StackTarget $target,
        public readonly int $ordinal,
    ) {}
}
