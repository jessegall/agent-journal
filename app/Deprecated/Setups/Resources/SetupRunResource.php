<?php

declare(strict_types=1);

namespace App\Deprecated\Setups\Resources;

use App\Deprecated\Setups\Enums\SetupStatus;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * An owner's run of a setup as it is sent out: the one value the model gives through asResource().
 *
 * @deprecated
 */
#[TypeScript]
final class SetupRunResource extends Resource
{
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly string $setupKey,
        public readonly string $stepKey,
        public readonly SetupStatus $status,
        public readonly int $revision,
        public readonly int $generation,
        public readonly CarbonImmutable|null $restartedAt = null,
        public readonly CarbonImmutable|null $dismissedAt = null,
        public readonly CarbonImmutable|null $completedAt = null,
    ) {}
}
