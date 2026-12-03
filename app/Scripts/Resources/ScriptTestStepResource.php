<?php

declare(strict_types=1);

namespace App\Scripts\Resources;

use App\Scripts\Data\ScriptTestAnswer;
use Spatie\LaravelData\Resource;

final class ScriptTestStepResource extends Resource
{
    public function __construct(
        public readonly string $id,
        public readonly string $runId,
        public readonly int $ordinal,
        public readonly ScriptTestAnswer $answer,
    ) {}
}
