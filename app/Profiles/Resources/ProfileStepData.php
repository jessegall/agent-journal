<?php

declare(strict_types=1);

namespace App\Profiles\Resources;

use App\Profiles\Models\ProfileStepResult;
use App\Scripts\Enums\StepStatus;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One recorded step of a profile run: how it ended, the port it left by and its bounded evidence.
 */
#[TypeScript]
final class ProfileStepData extends Resource
{
    public function __construct(
        public readonly string $step,
        public readonly StepStatus $status,
        public readonly string|null $port,
        public readonly string|null $evidence,
    ) {}

    public static function fromResult(ProfileStepResult $result): self
    {
        return self::from([
            'step' => $result->step_reference,
            'status' => $result->status,
            'port' => $result->port,
            'evidence' => $result->evidence,
        ]);
    }
}
