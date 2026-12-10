<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Pages\Setups\Data;

use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Where the owner stands in a setup, as every step's page shows it: the run and the revision its choices act on, the
 * setup's title, the step's place in it and the label that sets the setup aside.
 *
 * @deprecated
 */
#[TypeScript]
final class SetupCursorData extends Data
{
    public function __construct(
        #[Ulid]
        public readonly string $runId,
        public readonly int $revision,
        public readonly string $stepKey,
        public readonly string $setupTitle,
        public readonly int|null $stage,
        public readonly int $stageCount,
        public readonly bool $isLast,
        public readonly string $dismissLabel,
    ) {}
}
