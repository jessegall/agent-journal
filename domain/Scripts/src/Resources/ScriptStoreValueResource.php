<?php

declare(strict_types=1);

namespace Domain\Scripts\Resources;

use App\Engine\Data\JournalResource;
use Carbon\CarbonImmutable;
use Domain\Scripts\Data\StoreValueData;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * A value a script keeps between its runs as other code reads it.
 */
#[MapInputName(SnakeCaseMapper::class)]
final class ScriptStoreValueResource extends JournalResource
{
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly string $name,
        public readonly StoreValueData $value,
        public readonly CarbonImmutable $updatedAt,
    ) {}
}
