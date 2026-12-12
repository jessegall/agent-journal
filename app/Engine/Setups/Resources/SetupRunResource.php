<?php

declare(strict_types=1);

namespace App\Engine\Setups\Resources;

use App\Engine\Setups\Enums\SetupRunStatus;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;
use Spatie\LaravelData\Resource;

/**
 * How far an actor came through one setup, as it is sent out.
 */
#[MapInputName(SnakeCaseMapper::class)]
final class SetupRunResource extends Resource
{
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly string $setup,
        public readonly SetupRunStatus $status,
        public readonly int $stage,
    ) {}
}
