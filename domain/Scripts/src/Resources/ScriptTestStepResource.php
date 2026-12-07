<?php

declare(strict_types=1);

namespace Domain\Scripts\Resources;

use Domain\Scripts\Data\ScriptTestResult;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;

final class ScriptTestStepResource extends Resource
{
    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Ulid]
        public readonly string $runId,
        public readonly int $ordinal,
        public readonly ScriptTestResult $result,
    ) {}
}
